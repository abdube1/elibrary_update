<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LibraryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_allows_the_user_to_toggle_password_visibility(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('id="toggle-password"', false)
            ->assertSee('id="password-visibility-icon"', false)
            ->assertDontSee('password-hidden-icon', false)
            ->assertSee('width: 40px', false)
            ->assertSee('height: 36px', false)
            ->assertSee('input[type="text"]', false)
            ->assertSee('aria-label="Show password"', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('.password-field button:hover', false)
            ->assertSee('transform: translateY(-50%)', false)
            ->assertSee(route('password.request'), false)
            ->assertSee('name="remember"', false)
            ->assertSee('© 2027 , 3RD YEAR CS JU , All Rights Reserved. Designed By GROUP-6 ANIHSM');
    }

    public function test_about_section_is_only_visible_to_students(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('href="#about-library"', false)
            ->assertDontSee('id="about-library"', false);

        foreach (['admin', 'librarian', 'library_head'] as $index => $role) {
            $user = User::factory()->create([
                'role' => $role,
                'member_id' => 'ABOUT-STAFF-'.$index,
            ]);

            $this->actingAs($user)
                ->get(route('catalogue'))
                ->assertOk()
                ->assertDontSee('href="#about-library"', false)
                ->assertDontSee('id="about-library"', false);
        }
    }

    public function test_password_reset_link_is_sent_for_registered_email(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'reader@example.com',
            'member_id' => 'RESET-1',
        ]);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account exists for that email, a password reset link has been sent.');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_request_does_not_reveal_unknown_emails(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'unknown@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account exists for that email, a password reset link has been sent.');
    }

    public function test_user_can_reset_password_with_a_valid_reset_token(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'reader@example.com',
            'member_id' => 'RESET-2',
        ]);

        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect();

        $resetToken = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$resetToken): bool {
            $resetToken = $notification->token;

            return true;
        });

        $this->post(route('password.update'), [
            'token' => $resetToken,
            'email' => $user->email,
            'password' => 'replacement-password',
            'password_confirmation' => 'replacement-password',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Your password has been reset. Please sign in.');

        $this->assertTrue(Hash::check('replacement-password', $user->fresh()->password));
    }

    public function test_catalogue_theme_toggle_uses_icons_without_visible_text(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-THEME-1',
        ]);

        $this->actingAs($student)
            ->get(route('catalogue'))
            ->assertOk()
            ->assertSee('id="theme-toggle"', false)
            ->assertSee('data-theme-icon="dark"', false)
            ->assertSee('data-theme-icon="light"', false)
            ->assertSee('aria-label="Switch to dark mode"', false)
            ->assertDontSee('🌙 Dark')
            ->assertDontSee('☀️ Light');
    }

    public function test_guest_can_switch_catalogue_language_to_amharic_and_afaan_oromo(): void
    {
        $this->from(route('home'))
            ->post(route('language.update'), ['locale' => 'am'])
            ->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="am">', false)
            ->assertSee('አዲስ የመጡ መጽሐፍት');

        $this->from(route('home'))
            ->post(route('language.update'), ['locale' => 'om'])
            ->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="om">', false)
            ->assertSee('Kitaabota haaraa');
    }

    public function test_book_management_page_is_available_to_staff_roles(): void
    {
        Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        Category::create(['name' => 'Fiction']);
        $book = Book::create([
            'title' => 'Manageable Book',
            'author' => 'Library Author',
            'type' => 'book',
        ]);

        foreach (['librarian', 'library_head', 'admin'] as $index => $role) {
            $user = User::factory()->create([
                'role' => $role,
                'member_id' => 'STAFF-'.$index,
            ]);

            $this->actingAs($user)
                ->get(route('books.index'))
                ->assertOk()
                ->assertSee('Manageable Book')
                ->assertSee(route('books.update', $book), false);
        }
    }

    public function test_staff_can_search_books_and_duplicate_identifiers_are_rejected(): void
    {
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-BOOK-SEARCH']);
        $book = Book::create([
            'title' => 'Searchable Catalogue Book',
            'author' => 'Search Author',
            'type' => 'book',
            'isbn_13' => '9781234567890',
            'call_number' => 'QA76-UNIQUE',
        ]);
        Book::create(['title' => 'Other Book', 'author' => 'Other Author', 'type' => 'book']);

        $this->actingAs($librarian)
            ->get(route('books.index', ['search' => 'QA76-UNIQUE']))
            ->assertOk()
            ->assertSee($book->title)
            ->assertDontSee('Other Book');

        $this->post(route('books.store'), [
            'title' => 'Duplicate Identifier Book',
            'author' => 'Another Author',
            'type' => 'book',
            'isbn_13' => '9781234567890',
            'call_number' => 'QA76-UNIQUE',
            'copies_count' => 0,
            'branch_id' => $branch->id,
        ])->assertSessionHasErrors(['isbn_13', 'call_number']);
    }

    public function test_staff_can_import_books_and_copies_from_csv(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-CSV-IMPORT']);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $csv = UploadedFile::fake()->createWithContent(
            'books.csv',
            "title,author,isbn_13,call_number,publisher,publication_year,type,copies_count,branch_id\nImported CSV Book,CSV Author,9781234567893,QA-CSV-1,Library Press,2024,book,2,{$branch->id}\n",
        );

        $this->actingAs($librarian)
            ->post(route('books.import'), ['file' => $csv])
            ->assertRedirect()
            ->assertSessionHas('success', 'Imported 1 book(s) and 2 copies.');

        $book = Book::where('title', 'Imported CSV Book')->firstOrFail();
        $this->assertSame(2, $book->copies()->count());
        $this->assertDatabaseHas('book_copies', [
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-'.$book->id.'-1',
        ]);

        $this->get(route('books.index'))
            ->assertOk()
            ->assertSee('name="file"', false);
    }

    public function test_csv_import_rejects_duplicate_book_identifiers_without_partial_import(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-CSV-DUPLICATE']);
        Book::create([
            'title' => 'Existing Identifier Book',
            'author' => 'Library Author',
            'type' => 'book',
            'isbn_13' => '9781234567894',
        ]);
        $csv = UploadedFile::fake()->createWithContent(
            'duplicate.csv',
            "title,author,isbn_13,type\nShould Roll Back,CSV Author,9781234567894,book\n",
        );

        $this->actingAs($librarian)
            ->post(route('books.import'), ['file' => $csv])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('books', ['title' => 'Should Roll Back']);
    }

    public function test_librarian_can_return_an_active_loan_by_scanned_barcode(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-BARCODE-RETURN']);
        $member = User::factory()->create(['role' => 'student', 'member_id' => 'STU-BARCODE-RETURN']);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'Barcode Return Book', 'author' => 'Library Author', 'type' => 'book']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'RETURN-SCAN-1',
            'status' => 'borrowed',
        ]);
        $loan = Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => $member->id,
            'issue_date' => today(),
            'due_date' => today()->addDays(14),
            'status' => 'active',
        ]);

        $this->actingAs($librarian)
            ->get(route('librarian.dashboard'))
            ->assertOk()
            ->assertSee('data-barcode-scan', false);

        $this->post(route('circulation.return-barcode'), ['barcode' => $copy->barcode])
            ->assertRedirect()
            ->assertSessionHas('success', 'Returned on time.');

        $this->assertSame('returned', $loan->fresh()->status);
        $this->assertSame('available', $copy->fresh()->status);
    }

    public function test_student_cannot_open_book_management_page(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-1',
        ]);

        $this->actingAs($student)
            ->get(route('books.index'))
            ->assertForbidden();
    }

    public function test_admin_librarian_and_library_head_can_approve_pending_students(): void
    {
        foreach (['admin', 'librarian', 'library_head'] as $index => $role) {
            $staff = User::factory()->create([
                'role' => $role,
                'member_id' => 'APPROVER-'.$index,
            ]);
            $student = User::factory()->create([
                'role' => 'student',
                'member_id' => 'PENDING-'.$index,
                'is_active' => false,
                'approval_status' => 'pending',
            ]);

            $this->actingAs($staff)
                ->get(route('members.index'))
                ->assertOk()
                ->assertSee('Pending approval')
                ->assertSee(route('members.approve', $student), false);

            $this->post(route('members.approve', $student))
                ->assertRedirect()
                ->assertSessionHas('success', 'Student account approved. They can now sign in.');

            $this->assertTrue($student->fresh()->is_active);
            $this->assertSame('approved', $student->fresh()->approval_status);
        }
    }

    public function test_students_cannot_approve_other_student_accounts(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STUDENT-APPROVER',
        ]);
        $pendingStudent = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STUDENT-PENDING',
            'is_active' => false,
            'approval_status' => 'pending',
        ]);

        $this->actingAs($student)
            ->post(route('members.approve', $pendingStudent))
            ->assertForbidden();

        $this->assertSame('pending', $pendingStudent->fresh()->approval_status);
        $this->assertFalse($pendingStudent->fresh()->is_active);
    }

    public function test_admin_can_update_a_user_and_replace_their_password(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'member_id' => 'ADM-1',
        ]);
        $user = User::factory()->create([
            'role' => 'librarian',
            'member_id' => 'LIB-1',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), [
                'name' => 'Updated Librarian',
                'email' => $user->email,
                'member_id' => $user->member_id,
                'phone' => '555-0100',
                'role' => 'library_head',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('Updated Librarian', $user->name);
        $this->assertSame('library_head', $user->role);
        $this->assertSame('555-0100', $user->phone);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('new-password', $user->password));
    }

    public function test_admin_can_upload_and_view_profile_photos_for_any_user(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create([
            'role' => 'admin',
            'member_id' => 'ADMIN-USER-PHOTO',
        ]);
        $users = collect(['student', 'librarian', 'library_head', 'admin'])->map(
            fn (string $role, int $index): User => $role === 'admin'
                ? $admin
                : User::factory()->create([
                    'role' => $role,
                    'member_id' => 'USER-PHOTO-'.$index,
                ])
        );

        foreach ($users as $user) {
            $photo = UploadedFile::fake()->createWithContent(
                'profile.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC')
            );

            $this->actingAs($admin)
                ->put(route('admin.users.update', $user), [
                    'name' => $user->name,
                    'email' => $user->email,
                    'member_id' => $user->member_id,
                    'role' => $user->role,
                    'is_active' => '1',
                    'profile_photo' => $photo,
                ])
                ->assertRedirect()
                ->assertSessionHas('success', 'User account updated successfully.');

            $photoPath = $user->fresh()->profile_photo_path;
            $this->assertNotNull($photoPath);
            Storage::disk('local')->assertExists($photoPath);

            $this->get(route('admin.users.photo', $user))
                ->assertOk()
                ->assertHeader('content-type', 'image/png')
                ->assertHeader('cache-control', 'no-store, private');
        }

        $this->get(route('admin.users'))
            ->assertOk()
            ->assertSee(route('admin.users.photo', $users->first()), false)
            ->assertSee('enctype="multipart/form-data"', false);
    }

    public function test_non_admin_cannot_view_another_users_private_profile_photo(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STUDENT-PRIVATE-PHOTO',
            'profile_photo_path' => 'profile-photos/private.png',
        ]);
        Storage::fake('local');
        Storage::disk('local')->put('profile-photos/private.png', 'private-photo');
        $anotherStudent = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STUDENT-OTHER-PHOTO',
        ]);

        $this->actingAs($anotherStudent)
            ->get(route('admin.users.photo', $student))
            ->assertForbidden();
    }

    public function test_admin_management_rows_reveal_account_and_book_actions_when_selected(): void
    {
        Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $admin = User::factory()->create([
            'role' => 'admin',
            'member_id' => 'ADM-ROW-DETAILS',
        ]);
        $user = User::factory()->create([
            'role' => 'librarian',
            'member_id' => 'LIB-ROW-DETAILS',
        ]);
        $book = Book::create([
            'title' => 'Row Details Book',
            'author' => 'Library Author',
            'type' => 'book',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('data-details-row="user-details-'.$user->id.'"', false)
            ->assertSee('id="user-details-'.$user->id.'" hidden', false)
            ->assertSee(route('admin.users.update', $user), false)
            ->assertSee(route('admin.users.destroy', $user), false)
            ->assertDontSee('<summary>Edit account</summary>', false)
            ->assertDontSee('>Delete</button>', false);

        $this->get(route('books.index'))
            ->assertOk()
            ->assertSee('data-details-row="book-details-'.$book->id.'"', false)
            ->assertSee('id="book-details-'.$book->id.'" hidden', false)
            ->assertSee(route('books.update', $book), false)
            ->assertSee(route('books.destroy', $book), false)
            ->assertDontSee('<summary>Edit</summary>', false);
    }

    public function test_admin_cannot_change_their_own_role(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'member_id' => 'ADM-1',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'member_id' => $admin->member_id,
                'role' => 'student',
                'is_active' => '1',
            ])
            ->assertSessionHas('error');

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => 'secret-password',
            'is_active' => false,
        ]);

        $this->post(route('login.post'), [
            'email' => 'inactive@example.com',
            'password' => 'secret-password',
        ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_active_user_can_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'active@example.com',
            'password' => 'secret-password',
            'is_active' => true,
        ]);

        $this->post(route('login.post'), [
            'email' => 'active@example.com',
            'password' => 'secret-password',
        ])
            ->assertRedirect(route('dashboard.student'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_redirects_each_role_to_its_own_dashboard(): void
    {
        $dashboards = [
            'student' => 'dashboard.student',
            'librarian' => 'dashboard.librarian',
            'library_head' => 'dashboard.library-head',
            'admin' => 'dashboard.admin',
            'delivery_person' => 'delivery-person.deliveries',
        ];

        foreach ($dashboards as $role => $dashboard) {
            $user = User::factory()->create([
                'role' => $role,
                'member_id' => 'DASH-'.strtoupper($role),
                'password' => Hash::make('secret-password'),
            ]);

            $this->post(route('login.post'), [
                'email' => $user->email,
                'password' => 'secret-password',
            ])->assertRedirect(route($dashboard));
            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'));
        }
    }

    public function test_role_dashboard_routes_are_server_side_protected(): void
    {
        $student = User::factory()->create(['role' => 'student', 'member_id' => 'DASH-STUDENT-2']);

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertRedirect(route('dashboard.student'));

        $this->get(route('dashboard.admin'))->assertForbidden();
        $this->get(route('dashboard.library-head'))->assertForbidden();
    }

    public function test_dashboard_metrics_and_navigation_match_each_role(): void
    {
        $student = User::factory()->create(['role' => 'student', 'member_id' => 'DASH-LINK-STUDENT']);
        $this->actingAs($student)
            ->get(route('dashboard.student'))
            ->assertOk()
            ->assertSee(route('dashboard'))
            ->assertSee(route('my.loans'), false)
            ->assertDontSee(route('admin.users'), false);

        $admin = User::factory()->create(['role' => 'admin', 'member_id' => 'DASH-LINK-ADMIN']);
        $this->actingAs($admin)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertSee('id="theme-toggle"', false)
            ->assertSee(route('admin.users'), false)
            ->assertSee(route('admin.users', ['role' => 'staff']), false)
            ->assertSee(route('members.index'), false);
    }

    public function test_admin_can_create_update_and_delete_branches_and_categories(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'member_id' => 'ADM-STRUCTURE-1']);

        $this->actingAs($admin)
            ->post(route('admin.branches.store'), [
                'name' => 'North Branch',
                'code' => 'NORTH',
                'address' => 'North campus',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $branch = Branch::where('code', 'NORTH')->firstOrFail();
        $this->put(route('admin.branches.update', $branch), [
            'name' => 'North Learning Center',
            'code' => 'NORTH',
            'address' => 'North campus',
        ])->assertSessionHasNoErrors();
        $this->delete(route('admin.branches.destroy', $branch))->assertSessionHas('success');

        $this->post(route('admin.categories.store'), ['name' => 'History', 'ddc_code' => '900'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $category = Category::where('ddc_code', '900')->firstOrFail();
        $this->put(route('admin.categories.update', $category), [
            'name' => 'World History',
            'ddc_code' => '900',
        ])->assertSessionHasNoErrors();
        $this->delete(route('admin.categories.destroy', $category))->assertSessionHas('success');
    }

    public function test_librarian_cannot_manage_branches_or_categories(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-STRUCTURE-1']);

        $this->actingAs($librarian)
            ->post(route('admin.branches.store'), ['name' => 'Blocked', 'code' => 'BLOCKED'])
            ->assertForbidden();
    }

    public function test_admin_can_search_users_by_email_and_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'member_id' => 'ADM-SEARCH-1']);
        $librarian = User::factory()->create([
            'role' => 'librarian',
            'member_id' => 'LIB-SEARCH-1',
            'email' => 'find-me-librarian@example.com',
        ]);
        User::factory()->create(['role' => 'student', 'member_id' => 'STU-SEARCH-1']);

        $this->actingAs($admin)
            ->get(route('admin.users', ['search' => 'find-me', 'role' => 'staff']))
            ->assertOk()
            ->assertSee($librarian->email)
            ->assertDontSee('STU-SEARCH-1');

        $this->get(route('admin.users', ['role' => 'staff']))
            ->assertOk()
            ->assertSee($librarian->email)
            ->assertDontSee($admin->email);
    }

    public function test_admin_can_create_a_student_with_a_fayda_id_and_profile_photo(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'member_id' => 'ADM-CREATE-STUDENT']);
        $photo = UploadedFile::fake()->createWithContent(
            'student.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC')
        );

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Created Student',
                'email' => 'created-student@example.com',
                'password' => 'student-password',
                'role' => 'student',
                'member_id' => 'STU-ADMIN-CREATED',
                'national_id' => '123456789012',
                'department' => 'Computer Science',
                'phone' => '911223399',
                'phone_country' => 'Ethiopia',
                'phone_country_code' => '+251',
                'profile_photo' => $photo,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'User account created successfully.');

        $student = User::where('email', 'created-student@example.com')->firstOrFail();
        $this->assertSame('student', $student->role);
        $this->assertSame('123456789012', $student->national_id);
        $this->assertSame('Computer Science', $student->department);
        $this->assertTrue($student->is_active);
        $this->assertNotNull($student->profile_photo_path);
        Storage::disk('local')->assertExists($student->profile_photo_path);
    }

    public function test_admin_can_assign_additional_roles_without_granting_book_management_access(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'member_id' => 'ADM-NEW-ROLES']);
        $roles = ['library_security', 'cleaner', 'cashier', 'author'];

        foreach ($roles as $index => $role) {
            $email = $role.'@example.com';
            $this->actingAs($admin)
                ->post(route('admin.users.store'), [
                    'name' => ucfirst(str_replace('_', ' ', $role)),
                    'email' => $email,
                    'password' => 'role-password',
                    'role' => $role,
                    'member_id' => 'NEW-ROLE-'.$index,
                ])
                ->assertRedirect()
                ->assertSessionHas('success', 'User account created successfully.');

            $user = User::where('email', $email)->firstOrFail();
            $this->assertSame($role, $user->role);
            $this->actingAs($user)->get(route('books.index'))->assertForbidden();
        }

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Library Security / Police')
            ->assertSee('Cleaner')
            ->assertSee('Cashier')
            ->assertSee('Author');
    }

    public function test_inactive_authenticated_users_cannot_access_protected_routes(): void
    {
        $inactiveStudent = User::factory()->create([
            'role' => 'student',
            'member_id' => 'INACTIVE-SESSION',
            'is_active' => false,
        ]);

        $this->actingAs($inactiveStudent)
            ->get(route('my.loans'))
            ->assertForbidden();
    }

    public function test_user_with_library_history_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'member_id' => 'ADMIN-DELETE-1']);
        $student = User::factory()->create(['role' => 'student', 'member_id' => 'STU-HISTORY-1']);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $book = Book::create(['title' => 'History Book', 'author' => 'Library Author', 'type' => 'book']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'branch_id' => $branch->id,
            'barcode' => 'BC-HISTORY-1',
            'status' => 'borrowed',
        ]);
        Loan::create([
            'book_copy_id' => $copy->id,
            'user_id' => $student->id,
            'issue_date' => today(),
            'due_date' => today()->addDays(14),
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $student))
            ->assertSessionHas('error', 'This account has library history and cannot be deleted. Deactivate it instead.');

        $this->assertModelExists($student);
        $this->assertDatabaseHas('loans', ['user_id' => $student->id]);
    }

    public function test_librarian_can_manage_members_without_assigning_staff_roles(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-MEMBERS-1']);

        $this->actingAs($librarian)
            ->post(route('members.store'), [
                'name' => 'New Member',
                'email' => 'new-member@example.com',
                'password' => 'member-password',
                'member_id' => 'MEMBER-NEW-1',
                'role' => 'admin',
                'is_active' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Library member account created successfully.');

        $member = User::where('email', 'new-member@example.com')->firstOrFail();
        $this->assertSame('student', $member->role);
        $this->assertTrue($member->is_active);

        $this->put(route('members.update', $member), [
            'name' => 'Updated Member',
            'email' => $member->email,
            'member_id' => $member->member_id,
            'role' => 'admin',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame('Updated Member', $member->fresh()->name);
        $this->assertSame('student', $member->fresh()->role);
        $this->get(route('admin.users'))->assertForbidden();
    }

    public function test_digital_book_pdf_upload_and_access_require_an_active_login(): void
    {
        Storage::fake('local');
        $librarian = User::factory()->create([
            'role' => 'librarian',
            'member_id' => 'LIB-PDF-1',
            'is_active' => true,
        ]);
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-PDF-1',
            'is_active' => true,
        ]);
        $book = Book::create([
            'title' => 'Private Digital Book',
            'author' => 'Library Author',
            'type' => 'ebook',
        ]);
        $pdf = UploadedFile::fake()->createWithContent('digital-book.pdf', "%PDF-1.4\nPrivate test PDF");

        $this->actingAs($librarian)
            ->put(route('books.update', $book), [
                'title' => $book->title,
                'author' => $book->author,
                'type' => 'ebook',
                'has_digital' => '1',
                'digital_file' => $pdf,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Book updated successfully.');

        $book->refresh();
        $this->assertNotSame('sample.pdf', $book->digital_file_path);
        Storage::disk('local')->assertExists($book->digital_file_path);

        auth()->logout();
        $this->get(route('books.digital', $book))->assertRedirect(route('login'));

        $this->actingAs($student)
            ->get(route('books.digital', $book))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_digital_flag_cannot_be_enabled_without_a_real_pdf(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-PDF-2']);
        $book = Book::create([
            'title' => 'No Placeholder Digital Book',
            'author' => 'Library Author',
            'type' => 'ebook',
        ]);

        $this->actingAs($librarian)
            ->put(route('books.update', $book), [
                'title' => $book->title,
                'author' => $book->author,
                'type' => 'ebook',
                'has_digital' => '1',
            ])
            ->assertSessionHasErrors('digital_file');

        $this->assertFalse((bool) $book->fresh()->has_digital);
        $this->assertNull($book->fresh()->digital_file_path);
    }

    public function test_library_head_can_edit_an_existing_book(): void
    {
        Storage::fake('local');
        $head = User::factory()->create([
            'role' => 'library_head',
            'member_id' => 'HEAD-1',
        ]);
        $book = Book::create([
            'title' => 'Old Title',
            'author' => 'Original Author',
            'type' => 'book',
        ]);

        $this->actingAs($head)
            ->put(route('books.update', $book), [
                'title' => 'New Title',
                'subtitle' => 'Updated edition',
                'author' => 'Updated Author',
                'publisher' => 'Library Press',
                'publication_year' => 2024,
                'isbn_13' => '9781234567890',
                'call_number' => 'QA76.1',
                'type' => 'ebook',
                'has_digital' => '1',
                'digital_file' => UploadedFile::fake()->createWithContent('book.pdf', '%PDF-1.4 test content'),
                'description' => 'Updated book description.',
            ])
            ->assertRedirect();

        $book->refresh();
        $this->assertSame('New Title', $book->title);
        $this->assertSame('Updated Author', $book->author);
        $this->assertSame('ebook', $book->type);
        $this->assertTrue($book->has_digital);
        $this->assertNotNull($book->digital_file_path);
        Storage::disk('local')->assertExists($book->digital_file_path);
    }

    public function test_librarian_can_add_an_online_book_without_physical_copy_quantity_or_branch(): void
    {
        $librarian = User::factory()->create([
            'role' => 'librarian',
            'member_id' => 'LIB-ONLINE-BOOK',
        ]);

        $this->actingAs($librarian)
            ->post(route('books.store'), [
                'title' => 'Online Only Research Book',
                'author' => 'Library Author',
                'type' => 'ebook',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Book and copies added successfully.');

        $book = Book::where('title', 'Online Only Research Book')->firstOrFail();
        $this->assertSame(0, $book->copies()->count());
        $this->assertDatabaseCount('book_copies', 0);

        $this->get(route('books.index'))
            ->assertOk()
            ->assertSee('id="new-book-type"', false)
            ->assertSee('id="physical-copy-fields"', false)
            ->assertSee("newBookType.value === 'ebook'", false);
    }

    public function test_librarian_can_upload_a_cover_image_for_an_existing_book(): void
    {
        Storage::fake('local');
        $librarian = User::factory()->create([
            'role' => 'librarian',
            'member_id' => 'LIB-COVER-1',
        ]);
        $book = Book::create([
            'title' => 'Book With Cover',
            'author' => 'Library Author',
            'type' => 'book',
        ]);
        $cover = UploadedFile::fake()->createWithContent(
            'cover.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC')
        );

        $this->actingAs($librarian)
            ->put(route('books.update', $book), [
                'title' => 'Book With Cover',
                'author' => 'Library Author',
                'type' => 'book',
                'cover_image' => $cover,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Book updated successfully.');

        $book->refresh();
        $this->assertNotNull($book->cover_image);
        Storage::disk('local')->assertExists($book->cover_image);

        $this->get(route('books.cover', $book))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSee(route('books.cover', $book), false);
    }

    public function test_librarian_can_upload_a_cover_image_when_adding_a_book(): void
    {
        Storage::fake('local');
        $librarian = User::factory()->create([
            'role' => 'librarian',
            'member_id' => 'LIB-COVER-2',
        ]);
        $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);
        $cover = UploadedFile::fake()->createWithContent(
            'new-cover.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC')
        );

        $this->actingAs($librarian)
            ->post(route('books.store'), [
                'title' => 'New Book With Cover',
                'author' => 'Library Author',
                'type' => 'book',
                'copies_count' => 0,
                'branch_id' => $branch->id,
                'cover_image' => $cover,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Book and copies added successfully.');

        $book = Book::where('title', 'New Book With Cover')->firstOrFail();
        $this->assertNotNull($book->cover_image);
        Storage::disk('local')->assertExists($book->cover_image);

        $this->actingAs($librarian)
            ->get(route('books.index'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="cover_image"', false)
            ->assertSee(route('books.cover', $book), false);
    }

    public function test_student_cannot_edit_a_book(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-1',
        ]);
        $book = Book::create([
            'title' => 'Protected Title',
            'author' => 'Original Author',
            'type' => 'book',
        ]);

        $this->actingAs($student)
            ->put(route('books.update', $book), [
                'title' => 'Unauthorized Title',
                'author' => 'Unauthorized Author',
                'type' => 'book',
            ])
            ->assertForbidden();

        $this->assertSame('Protected Title', $book->fresh()->title);
    }
}
