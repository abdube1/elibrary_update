<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookDelivery;
use App\Models\Loan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookDeliveryController extends Controller
{
    public function store(Request $request, Book $book): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'student', 403);

        if (blank($user->phone) || blank($user->phone_country_code)) {
            return back()->with('error', 'Add a phone number to your profile before requesting delivery.');
        }

        $data = $request->validate([
            'campus' => ['required', 'string', 'max:150'],
            'building_block' => ['required', 'string', 'max:150'],
            'room_number' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', Rule::in([$user->phone])],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'directions' => ['nullable', 'string', 'max:1000'],
        ]);

        return DB::transaction(function () use ($book, $data, $user): RedirectResponse {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedBook = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();

            if (! $lockedUser->is_active) {
                return back()->with('error', 'This account is inactive and cannot request delivery.');
            }
            if ($lockedUser->hasActiveLoanForBook($lockedBook)) {
                return back()->with('error', 'You already have an active loan for this book.');
            }
            if (Loan::where('user_id', $lockedUser->id)->where('status', 'active')->count() >= config('library.max_physical_books')) {
                return back()->with('error', 'Borrowing limit reached.');
            }
            if (BookDelivery::where('user_id', $lockedUser->id)
                ->where('book_id', $lockedBook->id)
                ->whereIn('status', ['requested', 'approved', 'on_the_way'])
                ->exists()) {
                return back()->with('error', 'You already have a pending delivery for this book.');
            }

            $copy = BookCopy::where('book_id', $lockedBook->id)
                ->where('status', 'available')
                ->lockForUpdate()
                ->first();

            if (! $copy) {
                return back()->with('error', 'No physical copy is available for delivery.');
            }

            $copy->update(['status' => 'reserved']);
            $delivery = BookDelivery::create([
                'user_id' => $lockedUser->id,
                'book_id' => $lockedBook->id,
                'book_copy_id' => $copy->id,
                'campus' => $data['campus'],
                'building_block' => $data['building_block'],
                'room_number' => $data['room_number'],
                'phone' => $lockedUser->phone,
                'phone_country_code' => $lockedUser->phone_country_code,
                'directions' => $data['directions'] ?? null,
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'status' => 'requested',
                'requested_at' => now(),
            ]);

            AuditLog::create([
                'actor_id' => $lockedUser->id,
                'action' => 'delivery.requested',
                'subject_type' => BookDelivery::class,
                'subject_id' => $delivery->id,
                'metadata' => ['book_id' => $lockedBook->id, 'copy_id' => $copy->id],
            ]);

            return redirect()->route('deliveries.mine')->with('success', 'Book delivery requested.');
        });
    }

    public function approve(Request $request, BookDelivery $delivery): RedirectResponse
    {
        $data = $request->validate([
            'delivery_person_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn (Builder $query) => $query
                    ->where('role', 'delivery_person')
                    ->where('is_active', true)),
            ],
        ]);

        return DB::transaction(function () use ($delivery, $data): RedirectResponse {
            $delivery = BookDelivery::whereKey($delivery->id)->lockForUpdate()->firstOrFail();
            abort_unless($delivery->status === 'requested', 409, 'This delivery request is no longer awaiting approval.');

            $delivery->update([
                'status' => 'approved',
                'delivery_person_id' => $data['delivery_person_id'],
                'approved_at' => now(),
            ]);

            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'delivery.approved',
                'subject_type' => BookDelivery::class,
                'subject_id' => $delivery->id,
                'metadata' => ['delivery_person_id' => $delivery->delivery_person_id],
            ]);

            return back()->with('success', 'Delivery approved and assigned.');
        });
    }

    public function updateStatus(Request $request, BookDelivery $delivery): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['on_the_way', 'delivered'])]]);

        return DB::transaction(function () use ($delivery, $data, $request): RedirectResponse {
            $delivery = BookDelivery::whereKey($delivery->id)->lockForUpdate()->firstOrFail();
            abort_unless($delivery->delivery_person_id === $request->user()->id, 403);

            if ($data['status'] === 'on_the_way') {
                abort_unless($delivery->status === 'approved', 409, 'Only approved deliveries can be marked on the way.');
                $delivery->update(['status' => 'on_the_way', 'on_the_way_at' => now()]);

                return back()->with('success', 'Delivery marked on the way.');
            }

            abort_unless($delivery->status === 'on_the_way', 409, 'Mark the delivery on the way before confirming delivery.');
            $student = User::whereKey($delivery->user_id)->lockForUpdate()->firstOrFail();
            $copy = BookCopy::whereKey($delivery->book_copy_id)->lockForUpdate()->firstOrFail();

            if (! $student->is_active || $student->hasActiveLoanForBook($delivery->book)) {
                return back()->with('error', 'The student account or loan state prevents completing this delivery.');
            }
            if (Loan::where('user_id', $student->id)->where('status', 'active')->count() >= config('library.max_physical_books')) {
                return back()->with('error', 'The student has reached the borrowing limit.');
            }
            abort_unless($copy->status === 'reserved', 409, 'The reserved copy is no longer available for delivery.');

            $issueDate = Carbon::now();
            $dueDate = $issueDate->copy()->startOfDay()->addDays(14);
            $loan = Loan::create([
                'book_copy_id' => $copy->id,
                'user_id' => $student->id,
                'issued_by' => $request->user()->id,
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'status' => 'active',
            ]);
            $copy->update(['status' => 'borrowed']);
            $delivery->update([
                'status' => 'delivered',
                'delivered_at' => $issueDate,
                'loan_id' => $loan->id,
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => 'delivery.delivered',
                'subject_type' => BookDelivery::class,
                'subject_id' => $delivery->id,
                'metadata' => ['loan_id' => $loan->id, 'copy_id' => $copy->id, 'due_date' => $dueDate->toDateString()],
            ]);

            return back()->with('success', 'Delivery completed. Due: '.$dueDate->format('Y-m-d'));
        });
    }

    public function mine(Request $request): View
    {
        $deliveries = BookDelivery::with(['book', 'copy'])
            ->where('user_id', $request->user()->id)
            ->latest('requested_at')
            ->get();

        return view('circulation.deliveries', compact('deliveries'));
    }

    public function assigned(Request $request): View
    {
        $deliveries = BookDelivery::with(['book', 'user', 'copy'])
            ->where('delivery_person_id', $request->user()->id)
            ->whereIn('status', ['approved', 'on_the_way', 'delivered'])
            ->latest('requested_at')
            ->get();

        return view('delivery-person.deliveries', compact('deliveries'));
    }
}
