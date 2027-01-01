<?php

use App\Http\Controllers\AdminAppearanceController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookDeliveryController;
use App\Http\Controllers\BookInteractionController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CirculationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LibraryStructureController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogueController::class, 'index'])->name('home');
Route::get('/page-background', [AdminAppearanceController::class, 'image'])->name('page-background.image');
Route::post('/language', [LanguageController::class, 'update'])->name('language.update');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.post');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1')->name('password.update');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/books/{book}/cover', [BookController::class, 'cover'])->whereNumber('book')->name('books.cover');
Route::get('/books/{book}', [CatalogueController::class, 'show'])->whereNumber('book')->name('books.show');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'redirectByRole'])->middleware('active')->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');

    // Common for all logged-in users
    Route::get('/catalogue', [CatalogueController::class, 'index'])->middleware('active')->name('catalogue');
    Route::get('/books/{book}/digital', [CatalogueController::class, 'readDigital'])->middleware('active')->whereNumber('book')->name('books.digital');

    Route::middleware(['active', 'role:student'])->get('/dashboard/student', [DashboardController::class, 'index'])->name('dashboard.student');
    Route::middleware(['active', 'role:librarian'])->get('/dashboard/librarian', [DashboardController::class, 'index'])->name('dashboard.librarian');
    Route::middleware(['active', 'role:library_head'])->get('/dashboard/library-head', [DashboardController::class, 'index'])->name('dashboard.library-head');
    Route::middleware(['active', 'role:admin'])->get('/dashboard/admin', [DashboardController::class, 'index'])->name('dashboard.admin');

    // Student only: reserve, view own loans
    Route::middleware(['active', 'role:student'])->group(function () {
        Route::get('/my-deliveries', [BookDeliveryController::class, 'mine'])->name('deliveries.mine');
        Route::post('/books/{book}/deliveries', [BookDeliveryController::class, 'store'])->name('deliveries.store');
        Route::post('/loans/{loan}/return-request', [CirculationController::class, 'requestReturn'])->name('loans.return-requests.store');
        Route::get('/favorites', [CatalogueController::class, 'favorites'])->name('favorites.index');
        Route::post('/books/{book}/reviews', [BookInteractionController::class, 'storeReview'])->name('books.reviews.store');
        Route::delete('/books/{book}/reviews', [BookInteractionController::class, 'destroyReview'])->name('books.reviews.destroy');
        Route::post('/books/{book}/favorite', [BookInteractionController::class, 'toggleFavorite'])->name('books.favorites.toggle');
        Route::get('/my-loans', [CirculationController::class, 'myLoans'])->name('my.loans');
        Route::post('/books/{book}/reserve', [CirculationController::class, 'reserveBook'])->whereNumber('book')->name('books.reserve');
        Route::post('/books/{book}/borrow-request', [CirculationController::class, 'borrowRequest'])->whereNumber('book')->name('books.borrow');
    });

    // Librarian only: Issue/Return desk, manage books, reservations queue
    Route::middleware(['active', 'role:librarian,library_head,admin'])->group(function () {
        Route::get('/librarian/dashboard', [CirculationController::class, 'librarianDashboard'])->name('librarian.dashboard');
        Route::get('/members', [AdminUserController::class, 'members'])->name('members.index');
        Route::post('/members', [AdminUserController::class, 'storeMember'])->name('members.store');
        Route::put('/members/{user}', [AdminUserController::class, 'updateMember'])->name('members.update');
        Route::post('/members/{user}/approve', [AdminUserController::class, 'approveMember'])->name('members.approve');
        Route::post('/circulation/issue', [CirculationController::class, 'issueBook'])->name('circulation.issue');
        Route::post('/circulation/return-by-barcode', [CirculationController::class, 'returnByBarcode'])->name('circulation.return-barcode');
        Route::post('/circulation/return/{loan}', [CirculationController::class, 'returnBook'])->name('circulation.return');
        Route::post('/reservations/{reservation}/review', [CirculationController::class, 'reviewReservation'])->name('reservations.review');
        Route::post('/deliveries/{delivery}/approve', [BookDeliveryController::class, 'approve'])->name('deliveries.approve');
        Route::post('/return-requests/{returnRequest}/review', [CirculationController::class, 'reviewReturnRequest'])->name('loans.return-requests.review');
    });

    Route::middleware(['active', 'role:delivery_person'])->group(function () {
        Route::get('/delivery-person/deliveries', [BookDeliveryController::class, 'assigned'])->name('delivery-person.deliveries');
        Route::post('/delivery-person/deliveries/{delivery}/status', [BookDeliveryController::class, 'updateStatus'])->name('delivery-person.deliveries.status');
    });

    Route::middleware(['active', 'role:student'])->group(function () {
        Route::post('/my-reservations/{reservation}/cancel', [CirculationController::class, 'cancelReservation'])->name('reservations.cancel');
    });

    // Librarian & Library Head: Manage Books
    Route::middleware(['active', 'role:librarian,library_head,admin'])->group(function () {
        Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
        Route::get('/books/manage', [BookController::class, 'index'])->name('books.index');
        Route::post('/books/manage', [BookController::class, 'store'])->name('books.store');
        Route::post('/books/manage/import', [BookController::class, 'import'])->name('books.import');
        Route::put('/books/manage/{book}', [BookController::class, 'update'])->name('books.update');
        Route::post('/books/manage/{book}/copies', [BookController::class, 'storeCopy'])->name('books.copies.store');
        Route::put('/books/manage/{book}/copies/{copy}', [BookController::class, 'updateCopy'])->name('books.copies.update');
        Route::delete('/books/manage/{book}', [BookController::class, 'destroy'])->name('books.destroy');
        Route::post('/fines/{fine}/pay', [CirculationController::class, 'payFine'])->name('fines.pay');
    });

    // Library Head only: Reports
    Route::middleware(['active', 'role:library_head,admin'])->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });

    // Admin only: User Management
    Route::middleware(['active', 'role:admin'])->group(function () {
        Route::get('/admin/appearance', [AdminAppearanceController::class, 'edit'])->name('admin.appearance.edit');
        Route::post('/admin/appearance/background', [AdminAppearanceController::class, 'update'])->name('admin.appearance.update');
        Route::delete('/admin/appearance/background', [AdminAppearanceController::class, 'remove'])->name('admin.appearance.remove');
        Route::post('/admin/branches', [LibraryStructureController::class, 'storeBranch'])->name('admin.branches.store');
        Route::put('/admin/branches/{branch}', [LibraryStructureController::class, 'updateBranch'])->name('admin.branches.update');
        Route::delete('/admin/branches/{branch}', [LibraryStructureController::class, 'destroyBranch'])->name('admin.branches.destroy');
        Route::post('/admin/categories', [LibraryStructureController::class, 'storeCategory'])->name('admin.categories.store');
        Route::put('/admin/categories/{category}', [LibraryStructureController::class, 'updateCategory'])->name('admin.categories.update');
        Route::delete('/admin/categories/{category}', [LibraryStructureController::class, 'destroyCategory'])->name('admin.categories.destroy');
        Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users');
        Route::post('/admin/users', [AdminUserController::class, 'store'])->name('admin.users.store');
        Route::put('/admin/users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
        Route::delete('/admin/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
        Route::get('/admin/users/{user}/photo', [AdminUserController::class, 'photo'])->name('admin.users.photo');
        Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs');
    });
});
