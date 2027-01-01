<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function redirectByRole(): RedirectResponse
    {
        $route = match (auth()->user()->role) {
            'student' => 'dashboard.student',
            'librarian' => 'dashboard.librarian',
            'library_head' => 'dashboard.library-head',
            'admin' => 'dashboard.admin',
            'delivery_person' => 'delivery-person.deliveries',
            default => abort(403, 'This account has no assigned dashboard.'),
        };

        return redirect()->route($route);
    }

    public function index(): View
    {
        $user = auth()->user();
        $metrics = match ($user->role) {
            'delivery_person' => [
                'Assigned deliveries' => $user->assignedDeliveries()->whereIn('status', ['approved', 'on_the_way'])->count(),
                'Completed deliveries' => $user->assignedDeliveries()->where('status', 'delivered')->count(),
            ],
            'student' => [
                'Active loans' => Loan::where('user_id', $user->id)->where('status', 'active')->count(),
                'My reservations' => Reservation::where('user_id', $user->id)->where('status', 'pending')->count(),
                'Unpaid fines (ETB)' => number_format(Fine::where('user_id', $user->id)->where('is_paid', false)->sum('amount'), 2),
            ],
            'librarian', 'library_head' => [
                'Book titles' => Book::count(),
                'Available copies' => BookCopy::where('status', 'available')->count(),
                'Active loans' => Loan::where('status', 'active')->count(),
                'Pending reservations' => Reservation::where('status', 'pending')->count(),
                'Overdue loans' => Loan::where('status', 'active')->whereDate('due_date', '<', today())->count(),
            ],
            'admin' => [
                'Total accounts' => User::count(),
                'Members' => User::where('role', 'student')->count(),
                'Staff accounts' => User::whereIn('role', ['librarian', 'library_head', 'delivery_person', 'library_security', 'cleaner', 'cashier'])->count(),
                'Inactive accounts' => User::where('is_active', false)->count(),
            ],
            default => abort(403, 'This account has no assigned dashboard.'),
        };

        $metricLinks = match ($user->role) {
            'delivery_person' => [
                'Assigned deliveries' => route('delivery-person.deliveries'),
                'Completed deliveries' => route('delivery-person.deliveries'),
            ],
            'student' => [
                'Active loans' => route('my.loans'),
                'My reservations' => route('my.loans'),
                'Unpaid fines (ETB)' => route('my.loans'),
            ],
            'librarian', 'library_head' => [
                'Book titles' => route('catalogue'),
                'Available copies' => route('books.index'),
                'Active loans' => route('librarian.dashboard'),
                'Pending reservations' => route('librarian.dashboard'),
                'Overdue loans' => route('librarian.dashboard'),
            ],
            'admin' => [
                'Total accounts' => route('admin.users'),
                'Members' => route('members.index'),
                'Staff accounts' => route('admin.users', ['role' => 'staff']),
                'Inactive accounts' => route('admin.users', ['status' => 'inactive']),
            ],
            default => [],
        };

        return view('dashboard.index', compact('user', 'metrics', 'metricLinks'));
    }
}
