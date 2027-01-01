<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\DigitalAccessLog;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'export' => ['nullable', 'in:1,loans,fines,reservations'],
        ]);

        if (isset($filters['export'])) {
            return match ($filters['export']) {
                'fines' => $this->exportFines($filters),
                'reservations' => $this->exportReservations($filters),
                default => $this->exportLoans($filters),
            };
        }

        $filteredLoans = $this->applyDateFilters(Loan::query(), 'issue_date', $filters);
        $fineQuery = $this->applyDateFilters(Fine::query(), 'created_at', $filters);
        $reservationQuery = $this->applyDateFilters(Reservation::query(), 'reserved_at', $filters);
        $digitalLogQuery = $this->applyDateFilters(DigitalAccessLog::query(), 'created_at', $filters);
        $activityQuery = $this->applyDateFilters(
            AuditLog::query()->where('actor_role', 'librarian'),
            'created_at',
            $filters,
        );

        $topBooks = (clone $filteredLoans)
            ->join('book_copies', 'loans.book_copy_id', '=', 'book_copies.id')
            ->join('books', 'book_copies.book_id', '=', 'books.id')
            ->selectRaw('books.id, books.title, COUNT(loans.id) AS borrow_count')
            ->groupBy('books.id', 'books.title')
            ->orderByDesc('borrow_count')
            ->limit(10)
            ->get();
        $monthlyLoans = (clone $filteredLoans)->get(['issue_date'])
            ->groupBy(fn (Loan $loan): string => Carbon::parse($loan->issue_date)->format('Y-m'))
            ->map->count()
            ->sortKeys();

        return view('reports.index', [
            'filters' => $filters,
            'totalBooks' => Book::count(),
            'totalPhysicalCopies' => BookCopy::count(),
            'availableCopies' => BookCopy::where('status', 'available')->count(),
            'borrowedCopies' => BookCopy::where('status', 'borrowed')->count(),
            'totalMembers' => User::where('role', 'student')->count(),
            'activeLoans' => (clone $filteredLoans)->where('status', 'active')->count(),
            'returnedLoans' => (clone $filteredLoans)->where('status', 'returned')->count(),
            'overdueLoans' => (clone $filteredLoans)->where('status', 'active')->whereDate('due_date', '<', today())->count(),
            'pendingReservations' => (clone $reservationQuery)->where('status', 'pending')->count(),
            'totalFinesCollected' => (clone $fineQuery)->where('is_paid', true)->sum('amount'),
            'totalFinesPending' => (clone $fineQuery)->where('is_paid', false)->sum('amount'),
            'digitalViews' => (clone $digitalLogQuery)->where('action', 'view')->count(),
            'digitalDownloads' => (clone $digitalLogQuery)->where('action', 'download')->count(),
            'topBooks' => $topBooks,
            'monthlyLoans' => $monthlyLoans,
            'fines' => (clone $fineQuery)->with(['user', 'loan.copy.book'])->latest()->limit(100)->get(),
            'librarianActivity' => (clone $activityQuery)->with('actor')->latest()->limit(100)->get(),
        ]);
    }

    /**
     * @param  array{from?: string, to?: string, export?: string}  $filters
     */
    private function exportLoans(array $filters): StreamedResponse
    {
        return $this->streamCsv('library-loans.csv', [
            'Loan ID', 'Member', 'Book', 'Issue Date', 'Due Date', 'Return Date', 'Status',
        ], function ($output) use ($filters): void {
            $loans = $this->applyDateFilters(Loan::with(['copy.book', 'user']), 'issue_date', $filters);
            $loans->lazyById(500)->each(function (Loan $loan) use ($output): void {
                fputcsv($output, [
                    $loan->id,
                    $loan->user->name,
                    $loan->copy->book->title,
                    $loan->issue_date,
                    $loan->due_date,
                    $loan->return_date,
                    $loan->status,
                ], ',', '"', '');
            });
        });
    }

    /**
     * @param  array{from?: string, to?: string, export?: string}  $filters
     */
    private function exportFines(array $filters): StreamedResponse
    {
        return $this->streamCsv('library-fines.csv', [
            'Fine ID', 'Member', 'Book', 'Amount', 'Status', 'Created At', 'Paid At',
        ], function ($output) use ($filters): void {
            $fines = $this->applyDateFilters(Fine::with(['user', 'loan.copy.book']), 'created_at', $filters);
            $fines->lazyById(500)->each(function (Fine $fine) use ($output): void {
                fputcsv($output, [
                    $fine->id,
                    $fine->user->name,
                    $fine->loan->copy->book->title,
                    number_format((float) $fine->amount, 2, '.', ''),
                    $fine->is_paid ? 'Paid' : 'Unpaid',
                    $fine->created_at,
                    $fine->paid_at,
                ], ',', '"', '');
            });
        });
    }

    /**
     * @param  array{from?: string, to?: string, export?: string}  $filters
     */
    private function exportReservations(array $filters): StreamedResponse
    {
        return $this->streamCsv('library-reservations.csv', [
            'Reservation ID', 'Member', 'Book', 'Reserved At', 'Status', 'Review Status', 'Copy Barcode',
        ], function ($output) use ($filters): void {
            $reservations = $this->applyDateFilters(
                Reservation::with(['user', 'book', 'copy']),
                'reserved_at',
                $filters,
            );
            $reservations->lazyById(500)->each(function (Reservation $reservation) use ($output): void {
                fputcsv($output, [
                    $reservation->id,
                    $reservation->user->name,
                    $reservation->book->title,
                    $reservation->reserved_at,
                    $reservation->status,
                    $reservation->review_status,
                    $reservation->copy?->barcode,
                ], ',', '"', '');
            });
        });
    }

    /**
     * @param  array{from?: string, to?: string, export?: string}  $filters
     */
    private function applyDateFilters(Builder $query, string $column, array $filters): Builder
    {
        if (! empty($filters['from'])) {
            $query->whereDate($column, '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate($column, '<=', $filters['to']);
        }

        return $query;
    }

    /**
     * @param  list<string>  $headers
     */
    private function streamCsv(string $filename, array $headers, callable $writeRows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $writeRows): void {
            $output = fopen('php://output', 'w');
            if (! is_resource($output)) {
                throw new RuntimeException('Unable to open the CSV output stream.');
            }

            fputcsv($output, $headers, ',', '"', '');
            $writeRows($output);
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
