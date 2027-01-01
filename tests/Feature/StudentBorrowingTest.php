<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookReview;
use App\Models\Branch;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanReturnRequest;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ReservationAvailable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentBorrowingTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_review_and_favorite_a_book(): void
    {
        $student = User::factory()->create(['role' => 'student', 'member_id' => 'STU-REVIEW-1']);
        $book = Book::create(['title' => 'Reviewed Book', 'author' => 'Library Author', 'type' => 'book']);

        $this->actingAs($student)
            ->post(route('books.reviews.store', $book), ['rating' => 5, 'review' => 'Very useful book.'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $review = BookReview::where('book_id', $book->id)->where('user_id', $student->id)->firstOrFail();
        $this->assertSame(5, $review->rating);
        $this->assertSame('Very useful book.', $review->review);

        $this->post(route('books.reviews.store', $book), ['rating' => 4, 'review' => 'Updated review.'])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseCount('book_reviews', 1);
        $this->assertSame(4, $review->fresh()->rating);

        $this->post(route('books.favorites.toggle', $book))->assertRedirect();
        $this->assertTrue($student->favoriteBooks()->whereKey($book->id)->exists());
        $this->get(route('favorites.index'))->assertOk()->assertSee('Reviewed Book');

        $this->post(route('books.favorites.toggle', $book))->assertRedirect();
        $this->assertFalse($student->favoriteBooks()->whereKey($book->id)->exists());
    }

    public function test_only_students_can_review_or_favorite_books_and_ratings_are_limited(): void
    {
        $book = Book::create(['title' => 'Protected Book', 'author' => 'Library Author', 'type' => 'book']);
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-REVIEW-1']);

        $this->post(route('books.reviews.store', $book), ['rating' => 5, 'review' => 'Guest review'])
            ->assertRedirect(route('login'));

        $this->actingAs($librarian)
            ->post(route('books.reviews.store', $book), ['rating' => 5, 'review' => 'Staff review'])
            ->assertForbidden();

        $student = User::factory()->create(['role' => 'student', 'member_id' => 'STU-REVIEW-2']);
        $this->actingAs($student)
            ->post(route('books.reviews.store', $book), ['rating' => 6, 'review' => 'Invalid rating'])
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('book_reviews', 0);
    }

    public function test_catalogue_shows_new_and_popular_book_sections(): void
    {
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $popularBook = Book::create([
            'title' => 'Popular Library Book',
            'author' => 'Library Author',
            'type' => 'book',
            'created_at' => now()->subYear(),
            'updated_at' => now()->subYear(),
        ]);
        $copy = BookCopy::create([
            'book_id' => $popularBook->id,
            'branch_id' => $branch->id,
            'barcode' => 'POPULAR-1',
            'status' => 'borrowed',
        ]);
        Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => User::factory()->create(['role' => 'student', 'member_id' => 'STU-POPULAR-1'])->id,
            'issue_date' => today()->subDays(10),
            'due_date' => today()->addDays(4),
            'status' => 'active',
        ]);
        Book::create(['title' => 'New Arrival Book', 'author' => 'Library Author', 'type' => 'book']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('New Arrivals')
            ->assertSee('Popular Books')
            ->assertSee('New Arrival Book')
            ->assertSee('Popular Library Book');
    }

    public function test_catalogue_hides_borrow_action_from_students_for_available_books(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-1',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create([
            'title' => 'Available Book',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-1-1',
            'status' => 'available',
        ]);

        $this->actingAs($student)
            ->get(route('catalogue'))
            ->assertOk()
            ->assertSee('Available Book')
            ->assertDontSee(route('books.borrow', $book), false)
            ->assertDontSee('>Borrow</button>', false)
            ->assertSee('>Home</a>', false);

        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSee(route('books.borrow', $book), false)
            ->assertSee('Borrow Physical Book');
    }

    public function test_catalogue_book_row_links_to_details_for_visitors(): void
    {
        $book = Book::create([
            'title' => 'Public Catalogue Book',
            'author' => 'Library Author',
            'type' => 'book',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-book-url="'.route('books.show', $book).'"', false)
            ->assertSee('id="home-hero"', false)
            ->assertSee('Find your next great read')
            ->assertSee('Browse the collection')
            ->assertSee('name="search"', false)
            ->assertSee('action="'.route('home').'"', false)
            ->assertSee('>Home</a>', false);

        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Public Catalogue Book')
            ->assertDontSee('aria-label="Go back"', false)
            ->assertSee(route('home'), false)
            ->assertSee('>Home</a>', false)
            ->assertDontSee('Borrow Physical Book')
            ->assertSee(route('login'), false);
    }

    public function test_student_sees_download_action_for_a_downloadable_online_book(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-DIGITAL-1',
        ]);
        $book = Book::create([
            'title' => 'Downloadable Online Book',
            'author' => 'Library Author',
            'type' => 'ebook',
            'has_digital' => true,
            'is_downloadable' => true,
            'digital_file_path' => 'books/online-book.pdf',
        ]);

        $this->actingAs($student)
            ->get(route('catalogue'))
            ->assertOk()
            ->assertSee(route('books.digital', ['book' => $book, 'download' => 1]), false)
            ->assertSee('Download PDF')
            ->assertDontSee('Read Online');

        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSee(route('books.digital', ['book' => $book, 'download' => 1]), false)
            ->assertSee('Download Online Book')
            ->assertDontSee('Borrow Physical Book');
    }

    public function test_my_reservations_displays_owned_reservations_separately_from_loans(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-MY-BOOKS',
        ]);
        $anotherStudent = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-OTHER-BOOKS',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $borrowedBook = Book::create([
            'title' => 'Borrowed Database Systems',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        $borrowedCopy = BookCopy::create([
            'book_id' => $borrowedBook->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-1-3',
            'status' => 'borrowed',
        ]);
        $loan = Loan::create([
            'book_copy_id' => $borrowedCopy->id,
            'user_id' => $student->id,
            'issue_date' => '2026-12-30',
            'due_date' => '2027-01-13',
            'status' => 'active',
        ]);
        Fine::create([
            'loan_id' => $loan->id,
            'user_id' => $student->id,
            'amount' => 10,
            'is_paid' => false,
        ]);

        $reservedBook = Book::create([
            'title' => 'Reserved Computer Networks',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        Reservation::create([
            'book_id' => $reservedBook->id,
            'user_id' => $student->id,
            'branch_id' => $branch->id,
            'status' => 'pending',
        ]);

        $otherBook = Book::create([
            'title' => 'Another Student Book',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        Reservation::create([
            'book_id' => $otherBook->id,
            'user_id' => $anotherStudent->id,
            'branch_id' => $branch->id,
            'status' => 'pending',
        ]);

        $this->actingAs($student)
            ->get(route('my.loans'))
            ->assertOk()
            ->assertSee('My Reservations')
            ->assertSee('Borrowed Database Systems')
            ->assertSee('BC-1-3')
            ->assertSee('2026-12-30')
            ->assertSee('2027-01-13')
            ->assertSee('My Loans and Borrowing History')
            ->assertSee('My Fines')
            ->assertSee('ETB 10.00')
            ->assertSee('Reserved Computer Networks')
            ->assertSee('Pending')
            ->assertSee('Waiting for a copy')
            ->assertSee(route('reservations.cancel', Reservation::where('user_id', $student->id)->first()), false)
            ->assertDontSee('Another Student Book')
            ->assertDontSee('No reservations yet.');
    }

    public function test_student_return_request_does_not_change_loan_or_copy_until_staff_approval(): void
    {
        $student = User::factory()->create(['role' => 'student', 'member_id' => 'STU-RETURN-REQUEST']);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'Return Request Book', 'author' => 'Library Author', 'type' => 'book']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'RETURN-REQUEST-1',
            'status' => 'borrowed',
        ]);
        $loan = Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => $student->id,
            'issue_date' => today()->subDays(20),
            'due_date' => today()->subDays(2),
            'status' => 'active',
        ]);

        $this->actingAs($student)
            ->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Request return')
            ->assertSee(route('loans.return-requests.store', $loan), false);

        $otherStudent = User::factory()->create(['role' => 'student', 'member_id' => 'STU-RETURN-OTHER']);
        $this->actingAs($otherStudent)
            ->post(route('loans.return-requests.store', $loan))
            ->assertNotFound();
        $this->assertDatabaseCount('loan_return_requests', 0);

        $this->actingAs($student)
            ->post(route('loans.return-requests.store', $loan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $returnRequest = LoanReturnRequest::where('loan_id', $loan->id)->firstOrFail();
        $this->assertSame('pending', $returnRequest->status);
        $this->assertSame('active', $loan->fresh()->status);
        $this->assertSame('borrowed', $copy->fresh()->status);
        $this->assertDatabaseCount('fines', 0);
    }

    public function test_staff_approval_returns_copy_and_calculates_fine_through_request_date(): void
    {
        $this->travelTo('2027-01-04 10:00:00');
        $student = User::factory()->create(['role' => 'student', 'member_id' => 'STU-RETURN-APPROVE']);
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-RETURN-APPROVE']);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'Approved Return Book', 'author' => 'Library Author', 'type' => 'book']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'RETURN-APPROVE-1',
            'status' => 'borrowed',
        ]);
        $loan = Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => $student->id,
            'issue_date' => '2026-12-01',
            'due_date' => '2027-01-01',
            'status' => 'active',
        ]);
        $this->actingAs($student)->post(route('loans.return-requests.store', $loan))->assertRedirect();
        $returnRequest = LoanReturnRequest::where('loan_id', $loan->id)->firstOrFail();

        $this->travelTo('2027-01-08 15:00:00');
        $this->actingAs($librarian)
            ->post(route('loans.return-requests.review', $returnRequest), [
                'action' => 'approve',
                'received' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('returned', $loan->fresh()->status);
        $this->assertSame('2027-01-04', $loan->fresh()->return_date->toDateString());
        $this->assertSame('available', $copy->fresh()->status);
        $this->assertSame('approved', $returnRequest->fresh()->status);
        $this->assertSame(15.0, (float) Fine::where('loan_id', $loan->id)->value('amount'));
    }

    public function test_staff_cannot_approve_a_return_without_confirming_receipt(): void
    {
        $student = User::factory()->create(['role' => 'student', 'member_id' => 'STU-RETURN-NO-RECEIPT']);
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-RETURN-NO-RECEIPT']);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'Unconfirmed Return Book', 'author' => 'Library Author', 'type' => 'book']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'RETURN-NO-RECEIPT-1',
            'status' => 'borrowed',
        ]);
        $loan = Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => $student->id,
            'issue_date' => today(),
            'due_date' => today()->addDays(14),
            'status' => 'active',
        ]);
        $this->actingAs($student)->post(route('loans.return-requests.store', $loan))->assertRedirect();
        $returnRequest = LoanReturnRequest::where('loan_id', $loan->id)->firstOrFail();

        $this->actingAs($librarian)
            ->post(route('loans.return-requests.review', $returnRequest), ['action' => 'approve'])
            ->assertSessionHasErrors('received');

        $this->assertSame('active', $loan->fresh()->status);
        $this->assertSame('borrowed', $copy->fresh()->status);
        $this->assertSame('pending', $returnRequest->fresh()->status);
    }

    public function test_student_sees_a_reservation_after_reserving_an_unavailable_book(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-NEW-RESERVATION',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create([
            'title' => 'Unavailable Reserved Book',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-RESERVED-1',
            'status' => 'borrowed',
        ]);

        $this->actingAs($student)
            ->post(route('books.reserve', $book))
            ->assertRedirect()
            ->assertSessionHas('success', 'Reservation placed.');

        $this->get(route('my.loans'))
            ->assertOk()
            ->assertSee('Unavailable Reserved Book')
            ->assertSee('Cancel reservation');
    }

    public function test_empty_reservation_and_fine_sections_offer_clear_next_steps(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-EMPTY-ACTIVITY',
        ]);

        $this->actingAs($student)
            ->get(route('my.loans'))
            ->assertOk()
            ->assertSee('No reservations yet.')
            ->assertSee('Browse books to reserve')
            ->assertSee(route('catalogue'), false)
            ->assertSee('No fines have been recorded for your account.')
            ->assertDontSee('aria-label="Go back"', false);
    }

    public function test_student_can_cancel_only_their_own_pending_reservation(): void
    {
        $student = User::factory()->create(['role' => 'student', 'member_id' => 'STU-CANCEL-1']);
        $otherStudent = User::factory()->create(['role' => 'student', 'member_id' => 'STU-CANCEL-2']);
        $book = Book::create(['title' => 'Reserved for Cancellation', 'author' => 'Library Author', 'type' => 'book']);
        $reservation = Reservation::create([
            'book_id' => $book->id,
            'user_id' => $student->id,
            'status' => 'pending',
        ]);
        $otherReservation = Reservation::create([
            'book_id' => $book->id,
            'user_id' => $otherStudent->id,
            'status' => 'pending',
        ]);

        $this->actingAs($student)
            ->post(route('reservations.cancel', $otherReservation))
            ->assertNotFound();

        $this->post(route('reservations.cancel', $reservation))
            ->assertRedirect()
            ->assertSessionHas('success', 'Reservation cancelled.');

        $this->assertSame('cancelled', $reservation->fresh()->status);
        $this->assertSame('pending', $otherReservation->fresh()->status);
    }

    public function test_librarian_can_approve_and_fulfil_a_reserved_book_after_return(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-RESERVE-1']);
        $student = User::factory()->create(['role' => 'student', 'member_id' => 'STU-RESERVE-1']);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'Returned for Reservation', 'author' => 'Library Author', 'type' => 'book']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-RETURN-RES',
            'status' => 'borrowed',
        ]);
        $loan = Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => User::factory()->create(['role' => 'student', 'member_id' => 'STU-RETURN-RES'])->id,
            'issue_date' => today()->subDays(2),
            'due_date' => today()->addDays(10),
            'status' => 'active',
        ]);
        $reservation = Reservation::create([
            'book_id' => $book->id,
            'user_id' => $student->id,
            'branch_id' => $branch->id,
            'status' => 'pending',
        ]);

        $this->actingAs($librarian)
            ->post(route('circulation.return', $loan))
            ->assertRedirect();

        $reservation->refresh();
        $this->assertSame($copy->id, $reservation->book_copy_id);
        $this->assertSame('reserved', $copy->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $student->id,
            'type' => ReservationAvailable::class,
        ]);

        $this->post(route('reservations.review', $reservation), ['action' => 'approve'])
            ->assertRedirect();
        $this->assertSame('approved', $reservation->fresh()->review_status);

        $this->post(route('reservations.review', $reservation), ['action' => 'fulfill'])
            ->assertRedirect();
        $this->assertSame('fulfilled', $reservation->fresh()->status);
        $this->assertSame('borrowed', $copy->fresh()->status);
        $this->assertDatabaseHas('loans', [
            'book_copy_id' => $copy->id,
            'user_id' => $student->id,
            'status' => 'active',
        ]);
    }

    public function test_returning_a_book_on_its_due_date_does_not_create_a_fine(): void
    {
        $this->travelTo('2027-01-13 15:42:37');
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-DUE-DATE']);
        $student = User::factory()->create(['role' => 'student', 'member_id' => 'STU-DUE-DATE']);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'Due Date Book', 'author' => 'Library Author', 'type' => 'book']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-DUE-DATE',
            'status' => 'borrowed',
        ]);
        $loan = Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => $student->id,
            'issue_date' => '2027-01-01',
            'due_date' => '2027-01-13',
            'status' => 'active',
        ]);

        $this->actingAs($librarian)
            ->post(route('circulation.return', $loan))
            ->assertRedirect()
            ->assertSessionHas('success', 'Returned on time.');

        $this->assertDatabaseCount('fines', 0);
        $this->assertSame('returned', $loan->fresh()->status);
        $this->assertSame('2027-01-13 15:42:37', $loan->fresh()->return_date->format('Y-m-d H:i:s'));
    }

    public function test_returned_book_remains_in_the_students_borrowing_history(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-HISTORY-RETAINED',
        ]);
        $librarian = User::factory()->create([
            'role' => 'librarian',
            'member_id' => 'LIB-HISTORY-RETAINED',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create([
            'title' => 'Permanently Recorded Return',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-HISTORY-RETAINED',
            'status' => 'borrowed',
        ]);
        $loan = Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => $student->id,
            'issued_by' => $librarian->id,
            'issue_date' => today()->subDays(2),
            'due_date' => today()->addDays(5),
            'status' => 'active',
        ]);

        $this->actingAs($librarian)
            ->post(route('circulation.return', $loan))
            ->assertRedirect();

        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'book_copy_id' => $copy->id,
            'user_id' => $student->id,
            'status' => 'returned',
        ]);

        $this->actingAs($student)
            ->get(route('my.loans'))
            ->assertOk()
            ->assertSee('Permanently Recorded Return')
            ->assertSee('BC-HISTORY-RETAINED')
            ->assertSee('Returned');

        $this->expectException(QueryException::class);
        $copy->delete();
    }

    public function test_librarian_library_head_and_admin_can_view_complete_loan_history(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-STAFF-HISTORY',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create([
            'title' => 'Returned Staff History Book',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-STAFF-HISTORY',
            'status' => 'available',
        ]);
        Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => $student->id,
            'issue_date' => '2026-12-30 09:12:34',
            'due_date' => '2027-01-13',
            'return_date' => '2027-01-02 10:11:12',
            'status' => 'returned',
        ]);

        foreach (['librarian', 'library_head', 'admin'] as $index => $role) {
            $staff = User::factory()->create([
                'role' => $role,
                'member_id' => 'STAFF-HISTORY-'.$index,
            ]);

            $this->actingAs($staff)
                ->get(route('librarian.dashboard'))
                ->assertOk()
                ->assertSee('Borrowing History')
                ->assertSee('Returned Staff History Book')
                ->assertSee('STU-STAFF-HISTORY')
                ->assertSee('2026-12-30 09:12:34')
                ->assertSee('2027-01-02 10:11:12')
                ->assertSee('Returned');
        }

        $this->actingAs($student)
            ->get(route('librarian.dashboard'))
            ->assertForbidden();
    }

    public function test_catalogue_indicates_when_student_already_has_an_active_loan_for_a_book(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-1',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create([
            'title' => 'Database Systems',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        $borrowedCopy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-1-1',
            'status' => 'borrowed',
        ]);
        BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-1-2',
            'status' => 'available',
        ]);
        Loan::create([
            'book_copy_id' => $borrowedCopy->id,
            'user_id' => $student->id,
            'issue_date' => '2026-12-30',
            'due_date' => '2027-01-13',
            'status' => 'active',
        ]);

        $this->actingAs($student)
            ->get(route('catalogue'))
            ->assertOk()
            ->assertSee('Already borrowed', false)
            ->assertDontSee(route('books.borrow', $book), false);
    }

    public function test_student_borrowing_creates_a_loan_and_marks_the_copy_borrowed(): void
    {
        $this->travelTo('2026-12-30 09:00:00');
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-1',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create([
            'title' => 'Available Book',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-1-1',
            'status' => 'available',
        ]);

        $this->actingAs($student)
            ->post(route('books.borrow', $book))
            ->assertRedirect()
            ->assertSessionHas('success', 'Book borrowed successfully. Due: 2027-01-13');

        $this->assertDatabaseHas('loans', [
            'book_copy_id' => $copy->id,
            'user_id' => $student->id,
            'issued_by' => null,
            'issue_date' => '2026-12-30 09:00:00',
            'due_date' => '2027-01-13 00:00:00',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('book_copies', [
            'id' => $copy->id,
            'status' => 'borrowed',
        ]);
    }

    public function test_student_cannot_borrow_another_copy_of_a_book_they_already_have(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-1',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create([
            'title' => 'Database Systems',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        $borrowedCopy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-1-1',
            'status' => 'borrowed',
        ]);
        $availableCopy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-1-2',
            'status' => 'available',
        ]);
        Loan::create([
            'book_copy_id' => $borrowedCopy->id,
            'user_id' => $student->id,
            'issue_date' => '2026-12-30',
            'due_date' => '2027-01-13',
            'status' => 'active',
        ]);

        $this->actingAs($student)
            ->post(route('books.borrow', $book))
            ->assertRedirect()
            ->assertSessionHas('error', 'You already have an active loan for this book.');

        $this->assertDatabaseCount('loans', 1);
        $this->assertDatabaseHas('book_copies', [
            'id' => $availableCopy->id,
            'status' => 'available',
        ]);
    }

    public function test_student_can_borrow_the_same_book_again_after_returning_it(): void
    {
        $this->travelTo('2026-12-30 09:00:00');
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-1',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create([
            'title' => 'Database Systems',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        $returnedCopy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-1-1',
            'status' => 'available',
        ]);
        Loan::create([
            'book_copy_id' => $returnedCopy->id,
            'user_id' => $student->id,
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-15',
            'return_date' => '2026-12-14',
            'status' => 'returned',
        ]);

        $this->actingAs($student)
            ->post(route('books.borrow', $book))
            ->assertRedirect()
            ->assertSessionHas('success', 'Book borrowed successfully. Due: 2027-01-13');

        $this->assertDatabaseCount('loans', 2);
        $this->assertDatabaseHas('loans', [
            'book_copy_id' => $returnedCopy->id,
            'user_id' => $student->id,
            'status' => 'active',
            'due_date' => '2027-01-13 00:00:00',
        ]);
    }

    public function test_student_cannot_borrow_a_book_without_an_available_copy(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-1',
        ]);
        $book = Book::create([
            'title' => 'No Copies',
            'author' => 'Library Author',
            'type' => 'book',
        ]);

        $this->actingAs($student)
            ->post(route('books.borrow', $book))
            ->assertRedirect()
            ->assertSessionHas('error', 'This book is no longer available. Please reserve it instead.');

        $this->assertDatabaseCount('loans', 0);
    }

    public function test_student_with_an_unpaid_fine_cannot_borrow_a_book(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-1',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create([
            'title' => 'Available Book',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        $availableCopy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-1-1',
            'status' => 'available',
        ]);
        $previousBook = Book::create([
            'title' => 'Previously Borrowed Book',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        $previousCopy = BookCopy::create([
            'book_id' => $previousBook->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-2-1',
            'status' => 'borrowed',
        ]);
        $loan = Loan::create([
            'book_copy_id' => $previousCopy->id,
            'user_id' => $student->id,
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-15',
            'status' => 'active',
        ]);
        Fine::create([
            'loan_id' => $loan->id,
            'user_id' => $student->id,
            'amount' => 5,
            'is_paid' => false,
        ]);

        $this->actingAs($student)
            ->post(route('books.borrow', $book))
            ->assertRedirect()
            ->assertSessionHas('error', 'Unpaid fines: ETB 5');

        $this->assertDatabaseCount('loans', 1);
        $this->assertDatabaseHas('book_copies', [
            'id' => $availableCopy->id,
            'status' => 'available',
        ]);
    }

    public function test_student_cannot_borrow_more_than_the_physical_book_limit(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-1',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);

        for ($index = 1; $index <= 3; $index++) {
            $borrowedBook = Book::create([
                'title' => 'Borrowed Book '.$index,
                'author' => 'Library Author',
                'type' => 'book',
            ]);
            $borrowedCopy = BookCopy::create([
                'book_id' => $borrowedBook->id,
                'branch_id' => $branch->id,
                'barcode' => 'BORROWED-'.$index,
                'status' => 'borrowed',
            ]);

            Loan::create([
                'book_copy_id' => $borrowedCopy->id,
                'user_id' => $student->id,
                'issue_date' => '2026-12-01',
                'due_date' => '2026-12-15',
                'status' => 'active',
            ]);
        }

        $availableBook = Book::create([
            'title' => 'One More Book',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        $availableCopy = BookCopy::create([
            'book_id' => $availableBook->id,
            'branch_id' => $branch->id,
            'barcode' => 'AVAILABLE-1',
            'status' => 'available',
        ]);

        $this->actingAs($student)
            ->post(route('books.borrow', $availableBook))
            ->assertRedirect()
            ->assertSessionHas('error', 'Borrowing limit reached.');

        $this->assertDatabaseCount('loans', 3);
        $this->assertDatabaseHas('book_copies', [
            'id' => $availableCopy->id,
            'status' => 'available',
        ]);
    }

    public function test_librarian_cannot_issue_a_second_copy_of_the_same_book_to_a_member(): void
    {
        $librarian = User::factory()->create([
            'role' => 'librarian',
            'member_id' => 'LIB-1',
        ]);
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-1',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create([
            'title' => 'Database Systems',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        $borrowedCopy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-1-1',
            'status' => 'borrowed',
        ]);
        $availableCopy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-1-2',
            'status' => 'available',
        ]);
        Loan::create([
            'book_copy_id' => $borrowedCopy->id,
            'user_id' => $student->id,
            'issue_date' => '2026-12-30',
            'due_date' => '2027-01-13',
            'status' => 'active',
        ]);

        $this->actingAs($librarian)
            ->post(route('circulation.issue'), [
                'barcode' => $availableCopy->barcode,
                'member_id' => $student->member_id,
                'days' => 14,
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'You already have an active loan for this book.');

        $this->assertDatabaseCount('loans', 1);
        $this->assertDatabaseHas('book_copies', [
            'id' => $availableCopy->id,
            'status' => 'available',
        ]);
    }
}
