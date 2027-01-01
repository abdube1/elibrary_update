<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Branch;
use App\Models\Category;
use App\Models\DigitalAccessLog;
use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CatalogueController extends Controller
{
    public function index(Request $request, bool $favoritesOnly = false): View
    {
        $query = Book::with('category', 'copies');

        if ($favoritesOnly) {
            $query->whereHas('favoritedBy', fn ($users) => $users->whereKey($request->user()->id));
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%$s%")
                    ->orWhere('author', 'like', "%$s%")
                    ->orWhere('isbn_13', 'like', "%$s%")
                    ->orWhere('call_number', 'like', "%$s%")
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%$s%"));
            });
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('branch')) {
            $branchId = $request->branch;
            $query->whereHas('copies', fn ($q) => $q->where('branch_id', $branchId));
        }

        $books = $query->paginate(10)->withQueryString();
        $newBooks = Book::latest()->limit(4)->get();
        $popularBooks = Book::withCount(['copies as loan_count' => fn ($copies) => $copies
            ->join('loans', 'loans.book_copy_id', '=', 'book_copies.id')])
            ->orderByDesc('loan_count')
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();
        $branches = Branch::all();
        $categories = Category::all();
        $activeLoanBookIds = collect();
        $favoriteBookIds = [];

        if ($request->user()?->role === 'student') {
            $activeLoanBookIds = BookCopy::query()
                ->whereIn('book_id', $books->getCollection()->modelKeys())
                ->whereHas('loans', fn ($loanQuery) => $loanQuery
                    ->where('user_id', $request->user()->id)
                    ->where('status', 'active'))
                ->pluck('book_id')
                ->unique();

            $favoriteBookIds = $request->user()->favoriteBooks()
                ->whereIn('books.id', $books->getCollection()->modelKeys())
                ->pluck('books.id')
                ->all();
        }

        return view('catalogue.index', compact(
            'books',
            'branches',
            'categories',
            'activeLoanBookIds',
            'favoriteBookIds',
            'newBooks',
            'popularBooks',
            'favoritesOnly',
        ));
    }

    public function favorites(Request $request): View
    {
        return $this->index($request, true);
    }

    public function readDigital(Book $book, Request $request)
    {
        abort_unless($request->user()?->is_active, 403);

        if (! $book->has_digital || ! $book->digital_file_path || ! Storage::disk('local')->exists($book->digital_file_path)) {
            return back()->with('error', 'Digital version not available.');
        }

        if ($request->boolean('download')) {
            if (! $book->is_downloadable) {
                return back()->with('error', 'View-only eBook.');
            }

            DigitalAccessLog::create([
                'book_id' => $book->id,
                'user_id' => $request->user()->id,
                'action' => 'download',
            ]);

            return Storage::disk('local')->download($book->digital_file_path, $book->title.'.pdf');
        }

        DigitalAccessLog::create([
            'book_id' => $book->id,
            'user_id' => $request->user()->id,
            'action' => 'view',
        ]);

        return Storage::disk('local')->response($book->digital_file_path, null, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    public function show(Book $book, Request $request): View
    {
        $book->load('category', 'copies.branch', 'reviews.user');
        $book->loadAvg('reviews', 'rating');
        $book->loadCount('reviews');
        $activeLoan = $request->user()?->role === 'student'
            ? Loan::with('returnRequests')
                ->where('user_id', $request->user()->id)
                ->where('status', 'active')
                ->whereHas('copy', fn ($query) => $query->where('book_id', $book->id))
                ->first()
            : null;
        $hasActiveLoan = $activeLoan !== null;
        $pendingReturnRequest = $activeLoan?->returnRequests->firstWhere('status', 'pending');
        $isFavorite = $request->user()?->role === 'student'
            && $request->user()->favoriteBooks()->whereKey($book->id)->exists();
        $myReview = $request->user()?->role === 'student'
            ? $book->reviews->firstWhere('user_id', $request->user()->id)
            : null;

        return view('catalogue.show', compact('book', 'hasActiveLoan', 'isFavorite', 'myReview', 'activeLoan', 'pendingReturnRequest'));
    }
}
