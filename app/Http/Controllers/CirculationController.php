<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookDelivery;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanReturnRequest;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ReservationAvailable;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CirculationController extends Controller
{
    // Librarian circulation desk
    public function librarianDashboard()
    {
        $activeLoans = Loan::with(['copy.book', 'user'])
            ->where('status', 'active')
            ->orderBy('due_date')
            ->get();

        $loanHistory = Loan::with(['copy.book', 'user'])
            ->latest('issue_date')
            ->paginate(20, ['*'], 'history_page');

        $reservations = Reservation::with(['book', 'user', 'copy'])
            ->where('status', 'pending')
            ->orderBy('reserved_at')
            ->get();

        $fines = Fine::with(['loan.copy.book', 'user'])
            ->orderBy('is_paid')
            ->latest()
            ->get();
        $deliveries = BookDelivery::with(['book', 'copy', 'user', 'deliveryPerson'])
            ->whereIn('status', ['requested', 'approved', 'on_the_way'])
            ->latest('requested_at')
            ->get();
        $returnRequests = LoanReturnRequest::with(['loan.copy.book', 'user'])
            ->where('status', 'pending')
            ->orderBy('requested_at')
            ->get();
        $deliveryPeople = User::where('role', 'delivery_person')->where('is_active', true)->orderBy('name')->get();

        return view('circulation.librarian', compact('activeLoans', 'loanHistory', 'reservations', 'fines', 'deliveries', 'deliveryPeople', 'returnRequests'));
    }

    // Student's own loans & reservations
    public function myLoans()
    {
        $loans = Loan::with(['copy.book', 'returnRequests'])
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        $fines = Fine::with('loan.copy.book')
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        $reservations = Reservation::with(['book.copies', 'copy'])
            ->where('user_id', auth()->id())
            ->orderByDesc('reserved_at')
            ->get();

        $availabilityNotifications = auth()->user()->unreadNotifications
            ->where('type', ReservationAvailable::class);
        $deliveries = BookDelivery::with(['book', 'copy'])
            ->where('user_id', auth()->id())
            ->latest('requested_at')
            ->get();

        return view('circulation.myloans', compact('loans', 'fines', 'reservations', 'availabilityNotifications', 'deliveries'));
    }

    public function requestReturn(Request $request, Loan $loan): RedirectResponse
    {
        return DB::transaction(function () use ($request, $loan): RedirectResponse {
            $loan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            abort_unless($loan->user_id === $request->user()->id, 404);
            abort_unless($loan->status === 'active', 409, 'Only active loans can be returned.');

            if ($loan->returnRequests()->where('status', 'pending')->exists()) {
                return back()->with('error', 'A return request is already pending for this loan.');
            }

            LoanReturnRequest::create([
                'loan_id' => $loan->id,
                'user_id' => $request->user()->id,
                'status' => 'pending',
                'requested_at' => now(),
            ]);

            return back()->with('success', 'Return requested. The library must confirm receipt before the loan is closed.');
        });
    }

    public function reviewReturnRequest(Request $request, LoanReturnRequest $returnRequest): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'received' => ['required_if:action,approve', 'accepted'],
        ]);

        return DB::transaction(function () use ($request, $returnRequest, $data): RedirectResponse {
            $returnRequest = LoanReturnRequest::whereKey($returnRequest->id)->lockForUpdate()->firstOrFail();
            abort_unless($returnRequest->status === 'pending', 409, 'This return request has already been processed.');

            if ($data['action'] === 'reject') {
                $returnRequest->update([
                    'status' => 'rejected',
                    'processed_by' => $request->user()->id,
                    'processed_at' => now(),
                ]);

                return back()->with('success', 'Return request rejected. The loan remains active.');
            }

            $loan = Loan::whereKey($returnRequest->loan_id)->lockForUpdate()->firstOrFail();
            abort_unless($loan->status === 'active', 409, 'This loan has already been processed.');
            $copy = BookCopy::whereKey($loan->book_copy_id)->lockForUpdate()->firstOrFail();
            $requestedAt = Carbon::parse($returnRequest->requested_at);
            $overdueDays = $loan->overdueDays($requestedAt);
            $fineAmount = $overdueDays * config('library.fine_per_day');

            if ($fineAmount > 0) {
                Fine::create([
                    'loan_id' => $loan->id,
                    'user_id' => $loan->user_id,
                    'amount' => $fineAmount,
                    'is_paid' => false,
                ]);
            }

            $loan->update(['return_date' => $requestedAt, 'status' => 'returned']);
            $copy->update(['status' => 'available']);
            $returnRequest->update([
                'status' => 'approved',
                'received_at' => now(),
                'processed_at' => now(),
                'processed_by' => $request->user()->id,
                'fine_amount' => $fineAmount,
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => 'circulation.return_request.approved',
                'subject_type' => LoanReturnRequest::class,
                'subject_id' => $returnRequest->id,
                'metadata' => [
                    'loan_id' => $loan->id,
                    'copy_id' => $copy->id,
                    'requested_at' => $requestedAt->toDateTimeString(),
                    'fine_amount' => $fineAmount,
                ],
            ]);

            $reservation = Reservation::where('book_id', $loan->copy->book_id)
                ->where('status', 'pending')
                ->whereNull('book_copy_id')
                ->orderBy('reserved_at')
                ->lockForUpdate()
                ->first();
            if ($reservation) {
                $this->assignReturnedCopy($reservation, $copy);
            }

            return back()->with('success', $fineAmount > 0
                ? "Return approved. Fine: ETB {$fineAmount}"
                : 'Return approved. No fine is due.');
        });
    }

    public function issueBook(Request $request): RedirectResponse
    {
        $request->validate([
            'barcode' => 'required|exists:book_copies,barcode',
            'member_id' => 'required|exists:users,member_id',
            'days' => 'required|integer|min:1|max:30',
        ]);

        return DB::transaction(function () use ($request): RedirectResponse {
            $user = User::where('member_id', $request->member_id)->lockForUpdate()->firstOrFail();
            $copy = BookCopy::where('barcode', $request->barcode)->lockForUpdate()->firstOrFail();

            if ($copy->status !== 'available') {
                return back()->with('error', 'Copy not available.');
            }

            if ($error = $this->borrowingEligibilityError($user, $copy->book)) {
                return back()->with('error', $error);
            }

            $issueDate = Carbon::now();
            $dueDate = $issueDate->copy()->startOfDay()->addDays($request->integer('days'));
            $loan = Loan::create([
                'book_copy_id' => $copy->id,
                'user_id' => $user->id,
                'issued_by' => auth()->id(),
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'status' => 'active',
            ]);
            $copy->update(['status' => 'borrowed']);
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'circulation.issued',
                'subject_type' => Loan::class,
                'subject_id' => $loan->id,
                'metadata' => [
                    'member_id' => $user->id,
                    'book_id' => $copy->book_id,
                    'copy_id' => $copy->id,
                    'due_date' => $dueDate->toDateString(),
                ],
            ]);

            return back()->with('success', 'Issued. Due: '.$dueDate->format('Y-m-d'));
        });
    }

    public function returnBook(Loan $loan)
    {
        return DB::transaction(function () use ($loan) {
            $loan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            if ($loan->status !== 'active') {
                return back()->with('error', 'This loan has already been processed.');
            }

            $returnDate = Carbon::now();
            $dueDate = Carbon::parse($loan->due_date);
            $fineAmount = 0;

            if (Carbon::today()->gt($dueDate)) {
                $overdueDays = $dueDate->diffInDays(Carbon::today());
                $fineAmount = $overdueDays * config('library.fine_per_day');
                Fine::create([
                    'loan_id' => $loan->id,
                    'user_id' => $loan->user_id,
                    'amount' => $fineAmount,
                    'is_paid' => false,
                ]);
            }

            $loan->update(['return_date' => $returnDate, 'status' => 'returned']);
            $copy = BookCopy::whereKey($loan->book_copy_id)->lockForUpdate()->firstOrFail();
            $copy->update(['status' => 'available']);
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'circulation.returned',
                'subject_type' => Loan::class,
                'subject_id' => $loan->id,
                'metadata' => [
                    'member_id' => $loan->user_id,
                    'copy_id' => $copy->id,
                    'fine_amount' => $fineAmount,
                ],
            ]);

            $reservation = Reservation::where('book_id', $loan->copy->book_id)
                ->where('status', 'pending')
                ->whereNull('book_copy_id')
                ->orderBy('reserved_at')
                ->lockForUpdate()
                ->first();
            if ($reservation) {
                $this->assignReturnedCopy($reservation, $copy);
            }

            return back()->with('success', $fineAmount > 0 ? "Returned. Fine: ETB $fineAmount" : 'Returned on time.');
        });
    }

    public function returnByBarcode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string', 'exists:book_copies,barcode'],
        ]);

        $loan = Loan::query()
            ->where('status', 'active')
            ->whereHas('copy', fn ($query) => $query->where('barcode', $data['barcode']))
            ->first();

        if (! $loan) {
            return back()->with('error', 'No active loan was found for this barcode.');
        }

        return $this->returnBook($loan);
    }

    public function reserveBook(Book $book, Request $request)
    {
        $data = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        return DB::transaction(function () use ($book, $request, $data): RedirectResponse {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $lockedBook = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();

            if ($user->hasActiveLoanForBook($lockedBook)) {
                return back()->with('error', 'You already have an active loan for this book.');
            }

            if (BookCopy::where('book_id', $lockedBook->id)->where('status', 'available')->exists()) {
                return back()->with('error', 'Copies available. Borrow at library or request online.');
            }

            $exists = Reservation::where('book_id', $lockedBook->id)
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->exists();
            if ($exists) {
                return back()->with('error', 'Already reserved.');
            }

            $reservation = Reservation::create([
                'book_id' => $lockedBook->id,
                'user_id' => $user->id,
                'branch_id' => $data['branch_id'] ?? null,
                'status' => 'pending',
                'review_status' => 'pending',
            ]);
            AuditLog::create([
                'actor_id' => $user->id,
                'action' => 'reservation.created',
                'subject_type' => Reservation::class,
                'subject_id' => $reservation->id,
                'metadata' => ['book_id' => $lockedBook->id],
            ]);

            return back()->with('success', 'Reservation placed.');
        });
    }

    public function cancelReservation(Reservation $reservation): RedirectResponse
    {
        return DB::transaction(function () use ($reservation): RedirectResponse {
            $reservation = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            abort_unless($reservation->user_id === auth()->id(), 404);
            abort_unless($reservation->status === 'pending', 403, 'This reservation can no longer be cancelled.');

            $copy = $reservation->copy;
            $reservation->update(['status' => 'cancelled', 'review_status' => 'cancelled', 'book_copy_id' => null]);
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'reservation.cancelled',
                'subject_type' => Reservation::class,
                'subject_id' => $reservation->id,
                'metadata' => ['book_id' => $reservation->book_id],
            ]);
            if ($copy?->status === 'reserved') {
                $copy->update(['status' => 'available']);
                $nextReservation = Reservation::where('book_id', $reservation->book_id)
                    ->where('status', 'pending')
                    ->whereNull('book_copy_id')
                    ->orderBy('reserved_at')
                    ->lockForUpdate()
                    ->first();
                if ($nextReservation) {
                    $this->assignReturnedCopy($nextReservation, $copy);
                }
            }

            return back()->with('success', 'Reservation cancelled.');
        });
    }

    public function reviewReservation(Request $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validate(['action' => 'required|in:approve,reject,fulfill,cancel']);

        return DB::transaction(function () use ($reservation, $data): RedirectResponse {
            $reservation = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            abort_unless($reservation->status === 'pending', 409, 'This reservation is no longer pending.');

            if ($data['action'] === 'approve') {
                $reservation->update(['review_status' => 'approved']);
                AuditLog::create([
                    'actor_id' => auth()->id(),
                    'action' => 'reservation.approved',
                    'subject_type' => Reservation::class,
                    'subject_id' => $reservation->id,
                    'metadata' => ['book_id' => $reservation->book_id],
                ]);

                return back()->with('success', 'Reservation approved and remains queued until a copy is available.');
            }

            if (in_array($data['action'], ['reject', 'cancel'], true)) {
                $copy = $reservation->copy;
                $reservation->update([
                    'status' => 'cancelled',
                    'review_status' => $data['action'] === 'reject' ? 'rejected' : 'cancelled',
                    'book_copy_id' => null,
                ]);
                AuditLog::create([
                    'actor_id' => auth()->id(),
                    'action' => $data['action'] === 'reject' ? 'reservation.rejected' : 'reservation.cancelled',
                    'subject_type' => Reservation::class,
                    'subject_id' => $reservation->id,
                    'metadata' => ['book_id' => $reservation->book_id],
                ]);
                if ($copy?->status === 'reserved') {
                    $copy->update(['status' => 'available']);
                    $nextReservation = Reservation::where('book_id', $reservation->book_id)
                        ->where('status', 'pending')
                        ->whereNull('book_copy_id')
                        ->orderBy('reserved_at')
                        ->lockForUpdate()
                        ->first();
                    if ($nextReservation) {
                        $this->assignReturnedCopy($nextReservation, $copy);
                    }
                }

                return back()->with('success', 'Reservation '.$data['action'].'ed.');
            }

            abort_unless($reservation->review_status === 'approved', 409, 'Approve this reservation before fulfilling it.');
            $copy = $reservation->copy;
            abort_unless($copy && $copy->status === 'reserved', 409, 'No copy has been assigned to this reservation yet.');
            $copy = BookCopy::whereKey($copy->id)->lockForUpdate()->firstOrFail();
            $user = User::whereKey($reservation->user_id)->lockForUpdate()->firstOrFail();

            if ($error = $this->borrowingEligibilityError($user, $reservation->book)) {
                return back()->with('error', $error);
            }

            $issueDate = Carbon::now();
            $dueDate = $issueDate->copy()->startOfDay()->addDays(14);
            $loan = Loan::create([
                'book_copy_id' => $copy->id,
                'user_id' => $user->id,
                'issued_by' => auth()->id(),
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'status' => 'active',
            ]);
            $copy->update(['status' => 'borrowed']);
            $reservation->update(['status' => 'fulfilled']);
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'reservation.fulfilled',
                'subject_type' => Reservation::class,
                'subject_id' => $reservation->id,
                'metadata' => [
                    'book_id' => $reservation->book_id,
                    'copy_id' => $copy->id,
                    'loan_id' => $loan->id,
                ],
            ]);

            return back()->with('success', 'Reservation fulfilled. Due: '.$dueDate->format('Y-m-d'));
        });
    }

    public function borrowRequest(Book $book, Request $request): RedirectResponse
    {
        return DB::transaction(function () use ($book, $request): RedirectResponse {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            if ($error = $this->borrowingEligibilityError($user, $book)) {
                return back()->with('error', $error);
            }

            $copy = BookCopy::where('book_id', $book->id)
                ->where('status', 'available')
                ->lockForUpdate()
                ->first();

            if (! $copy) {
                return back()->with('error', 'This book is no longer available. Please reserve it instead.');
            }

            $issueDate = Carbon::now();
            $dueDate = $issueDate->copy()->startOfDay()->addDays(14);

            $loan = Loan::create([
                'book_copy_id' => $copy->id,
                'user_id' => $user->id,
                'issued_by' => null,
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'status' => 'active',
            ]);
            $copy->update(['status' => 'borrowed']);
            AuditLog::create([
                'actor_id' => $user->id,
                'action' => 'circulation.borrowed',
                'subject_type' => Loan::class,
                'subject_id' => $loan->id,
                'metadata' => [
                    'book_id' => $book->id,
                    'copy_id' => $copy->id,
                    'due_date' => $dueDate->toDateString(),
                ],
            ]);

            return back()->with('success', 'Book borrowed successfully. Due: '.$dueDate->format('Y-m-d'));
        });
    }

    public function payFine(Fine $fine): RedirectResponse
    {
        return DB::transaction(function () use ($fine): RedirectResponse {
            $fine = Fine::whereKey($fine->id)->lockForUpdate()->firstOrFail();
            if ($fine->is_paid) {
                return back()->with('error', 'This fine has already been paid.');
            }

            $fine->update(['is_paid' => true, 'paid_at' => now()]);
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'fine.paid',
                'subject_type' => Fine::class,
                'subject_id' => $fine->id,
                'metadata' => [
                    'member_id' => $fine->user_id,
                    'amount' => $fine->amount,
                ],
            ]);

            return back()->with('success', 'Fine marked as paid.');
        });
    }

    private function borrowingEligibilityError(User $user, Book $book): ?string
    {
        if (! $user->is_active) {
            return 'This account is inactive and cannot borrow books.';
        }

        if ($user->hasActiveLoanForBook($book)) {
            return 'You already have an active loan for this book.';
        }

        $activeLoans = Loan::where('user_id', $user->id)->where('status', 'active')->count();
        if ($activeLoans >= config('library.max_physical_books')) {
            return 'Borrowing limit reached.';
        }

        $unpaidFines = Fine::where('user_id', $user->id)->where('is_paid', false)->sum('amount');
        if ($unpaidFines > 0) {
            return "Unpaid fines: ETB $unpaidFines";
        }

        return null;
    }

    private function assignReturnedCopy(Reservation $reservation, BookCopy $copy): void
    {
        $reservation->update(['book_copy_id' => $copy->id]);
        $copy->update(['status' => 'reserved']);
        $reservation->user->notify(new ReservationAvailable(
            $reservation->id,
            $reservation->book_id,
            $reservation->book->title,
        ));
    }
}
