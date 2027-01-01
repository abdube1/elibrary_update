<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Branch;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\LibrarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryAuditAndInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_librarian_can_add_and_update_individual_book_copies_with_audit_records(): void
    {
        $librarian = User::factory()->create([
            'name' => 'Audit Librarian',
            'role' => 'librarian',
            'member_id' => 'LIB-COPY-1',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'Copy Management Book', 'author' => 'Library Author', 'type' => 'book']);

        $this->actingAs($librarian)
            ->post(route('books.copies.store', $book), [
                'barcode' => 'COPY-MANUAL-1',
                'branch_id' => $branch->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Book copy COPY-MANUAL-1 added.');

        $copy = BookCopy::where('barcode', 'COPY-MANUAL-1')->firstOrFail();
        $this->assertSame('available', $copy->status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $librarian->id,
            'actor_role' => 'librarian',
            'action' => 'book_copy.created',
            'subject_id' => $copy->id,
        ]);

        $this->put(route('books.copies.update', [$book, $copy]), [
            'barcode' => 'COPY-MANUAL-1-UPDATED',
            'branch_id' => $branch->id,
            'status' => 'maintenance',
        ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Book copy COPY-MANUAL-1-UPDATED updated.');

        $this->assertDatabaseHas('book_copies', [
            'id' => $copy->id,
            'barcode' => 'COPY-MANUAL-1-UPDATED',
            'status' => 'maintenance',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $librarian->id,
            'action' => 'book_copy.updated',
            'subject_id' => $copy->id,
        ]);
    }

    public function test_copy_management_cannot_override_circulation_or_access_other_books_copies(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-COPY-2']);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'Circulation Copy', 'author' => 'Library Author', 'type' => 'book']);
        $otherBook = Book::create(['title' => 'Different Book', 'author' => 'Library Author', 'type' => 'book']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'COPY-BORROWED',
            'status' => 'borrowed',
        ]);

        $this->actingAs($librarian)
            ->put(route('books.copies.update', [$otherBook, $copy]), [
                'barcode' => 'COPY-BORROWED',
                'branch_id' => $branch->id,
                'status' => 'available',
            ])
            ->assertNotFound();

        $this->put(route('books.copies.update', [$book, $copy]), [
            'barcode' => 'COPY-BORROWED',
            'branch_id' => $branch->id,
            'status' => 'available',
        ])->assertStatus(409);

        $this->assertSame('borrowed', $copy->fresh()->status);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'book_copy.updated']);
    }

    public function test_students_cannot_manage_copies_or_view_admin_audit_logs(): void
    {
        $student = User::factory()->create(['role' => 'student', 'member_id' => 'STU-COPY-1']);
        $book = Book::create(['title' => 'Restricted Copy', 'author' => 'Library Author', 'type' => 'book']);

        $this->actingAs($student)
            ->post(route('books.copies.store', $book), [
                'barcode' => 'STUDENT-COPY',
                'branch_id' => 1,
            ])
            ->assertForbidden();

        $this->get(route('admin.audit-logs'))->assertForbidden();
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_admin_audit_logs_show_staff_activity_and_remain_role_protected(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'member_id' => 'ADMIN-AUDIT-1']);
        $librarian = User::factory()->create([
            'name' => 'Audit Librarian',
            'role' => 'librarian',
            'member_id' => 'LIB-AUDIT-1',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'Audited Book', 'author' => 'Library Author', 'type' => 'book']);

        $this->actingAs($librarian)
            ->post(route('books.copies.store', $book), [
                'barcode' => 'COPY-AUDITED',
                'branch_id' => $branch->id,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.audit-logs'))
            ->assertOk()
            ->assertSee('book_copy.created')
            ->assertSee('Audit Librarian')
            ->assertSee('librarian');
    }

    public function test_library_head_can_review_librarian_activity_and_export_reports(): void
    {
        $head = User::factory()->create(['role' => 'library_head', 'member_id' => 'HEAD-REPORTS-1']);
        $librarian = User::factory()->create([
            'name' => 'Report Librarian',
            'role' => 'librarian',
            'member_id' => 'LIB-REPORTS-1',
        ]);
        $member = User::factory()->create(['role' => 'student', 'member_id' => 'STU-REPORTS-1']);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'Audit Report Book', 'author' => 'Library Author', 'type' => 'book']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'COPY-REPORT-1',
            'status' => 'borrowed',
        ]);
        $loan = Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => $member->id,
            'issue_date' => today(),
            'due_date' => today()->addDays(14),
            'status' => 'active',
        ]);
        Fine::create([
            'loan_id' => $loan->id,
            'user_id' => $member->id,
            'amount' => 15,
            'is_paid' => false,
        ]);
        $reservation = Reservation::create([
            'book_id' => $book->id,
            'user_id' => $member->id,
            'status' => 'pending',
        ]);
        AuditLog::create([
            'actor_id' => $librarian->id,
            'action' => 'circulation.issued',
            'subject_type' => Loan::class,
            'subject_id' => $loan->id,
            'metadata' => ['book_id' => $book->id],
        ]);

        $this->actingAs($head)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Librarian Activity')
            ->assertSee('Report Librarian')
            ->assertSee('circulation.issued')
            ->assertSee('window.print()', false)
            ->assertSee('@media print', false)
            ->assertSee('Export loans CSV');

        $fineCsv = $this->get(route('reports.index', ['export' => 'fines']))
            ->assertDownload('library-fines.csv');
        $this->assertStringContainsString('15.00', $fineCsv->streamedContent());

        $reservationCsv = $this->get(route('reports.index', ['export' => 'reservations']))
            ->assertDownload('library-reservations.csv');
        $this->assertStringContainsString((string) $reservation->id, $reservationCsv->streamedContent());
        $this->assertStringContainsString('Audit Report Book', $reservationCsv->streamedContent());

        $loanCsv = $this->get(route('reports.index', ['export' => 'loans']))
            ->assertDownload('library-loans.csv');
        $this->assertStringContainsString('Audit Report Book', $loanCsv->streamedContent());
    }

    public function test_seeded_books_do_not_reference_placeholder_digital_files(): void
    {
        $this->seed(LibrarySeeder::class);

        $this->assertDatabaseMissing('books', ['digital_file_path' => 'sample.pdf']);
        $this->assertSame(0, Book::where('has_digital', true)->count());
    }

    public function test_book_deletion_does_not_destroy_circulation_history(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-DELETE-1']);
        $member = User::factory()->create(['role' => 'student', 'member_id' => 'STU-DELETE-1']);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'History Protected Book', 'author' => 'Library Author', 'type' => 'book']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'COPY-HISTORY-1',
            'status' => 'borrowed',
        ]);
        Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => $member->id,
            'issue_date' => today(),
            'due_date' => today()->addDays(14),
            'status' => 'active',
        ]);

        $this->actingAs($librarian)
            ->delete(route('books.destroy', $book))
            ->assertRedirect()
            ->assertSessionHas('error', 'This book has circulation history and cannot be deleted.');

        $this->assertModelExists($book);
        $this->assertDatabaseHas('loans', ['book_copy_id' => $copy->id, 'user_id' => $member->id]);
    }
}
