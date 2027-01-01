<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_registration_stores_department_and_selected_phone_country(): void
    {
        $response = $this->get(route('register'))
            ->assertOk()
            ->assertSee('Ethiopia (+251)')
            ->assertSee('United States (+1)')
            ->assertSee('Computer Science')
            ->assertSee('name="department"', false);

        $this->assertGreaterThanOrEqual(190, substr_count($response->getContent(), 'data-calling-code='));

        $this->post(route('register.post'), [
            'name' => 'Country Code Student',
            'member_id' => 'STU-COUNTRY-1',
            'email' => 'country-student@example.com',
            'department' => 'Computer Science',
            'phone_country' => 'Ethiopia',
            'phone_country_code' => '+251',
            'phone' => '911223344',
            'national_id' => '123456789012',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Registration submitted. Your account is waiting for approval by library staff.');

        $student = User::where('email', 'country-student@example.com')->firstOrFail();
        $this->assertSame('Computer Science', $student->department);
        $this->assertSame('Ethiopia', $student->phone_country);
        $this->assertSame('+251', $student->phone_country_code);
        $this->assertSame('911223344', $student->phone);
        $this->assertSame('pending', $student->approval_status);
        $this->assertFalse($student->is_active);

        $this->post(route('login.post'), [
            'email' => $student->email,
            'password' => 'password123',
        ])->assertRedirect()
            ->assertSessionHas('error', 'Your account is waiting for approval by library staff.');
    }

    public function test_registration_rejects_malformed_phone_numbers(): void
    {
        $this->from(route('register'))
            ->post(route('register.post'), [
                'name' => 'Invalid Phone Student',
                'member_id' => 'STU-INVALID-PHONE',
                'email' => 'invalid-phone@example.com',
                'department' => 'Computer Science',
                'phone_country' => 'Ethiopia',
                'phone_country_code' => '+251',
                'phone' => 'call-me-please',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['phone']);

        $this->assertDatabaseMissing('users', ['email' => 'invalid-phone@example.com']);
    }

    public function test_profile_requires_authentication(): void
    {
        $this->get(route('profile.edit'))
            ->assertRedirect(route('login'));

        $this->put(route('profile.update'), [])
            ->assertRedirect(route('login'));
    }

    public function test_user_can_update_their_phone_and_upload_a_private_photo_without_changing_identity_fields(): void
    {
        Storage::fake('local');
        $user = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-PROFILE-1',
            'is_active' => false,
        ]);
        $originalName = $user->name;
        $originalEmail = $user->email;
        $photo = UploadedFile::fake()->createWithContent(
            'profile.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC')
        );

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Tampered Name',
                'email' => 'tampered-profile@example.com',
                'phone' => '0911000000',
                'phone_country' => 'Ethiopia',
                'phone_country_code' => '+251',
                'department' => 'Computer Science',
                'profile_photo' => $photo,
                'role' => 'admin',
                'member_id' => 'CHANGED-ID',
                'is_active' => true,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success', 'Your profile has been updated.');

        $user->refresh();
        $this->assertSame($originalName, $user->name);
        $this->assertSame($originalEmail, $user->email);
        $this->assertSame('0911000000', $user->phone);
        $this->assertSame('Ethiopia', $user->phone_country);
        $this->assertSame('+251', $user->phone_country_code);
        $this->assertSame('Computer Science', $user->department);
        $this->assertSame('student', $user->role);
        $this->assertSame('STU-PROFILE-1', $user->member_id);
        $this->assertFalse($user->is_active);
        $this->assertNotNull($user->profile_photo_path);
        $this->assertNotNull($user->profile_completed_at);
        Storage::disk('local')->assertExists($user->profile_photo_path);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee('Computer Science')
            ->assertSee('+251 0911000000')
            ->assertSee(route('profile.photo'), false)
            ->assertSee(route('profile.edit'), false)
            ->assertSee('Profile details are locked after their initial submission.')
            ->assertDontSee('name="phone"', false)
            ->assertDontSee('name="profile_photo"', false)
            ->assertDontSee('name="name"', false)
            ->assertDontSee('name="email"', false)
            ->assertDontSee('Account type:');

        $this->get(route('profile.photo'))->assertOk();
    }

    public function test_student_cannot_change_profile_information_after_initial_submission(): void
    {
        Storage::fake('local');
        $user = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-PROFILE-LOCK',
            'phone' => null,
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), ['phone' => '555-0101'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success', 'Your profile has been updated.');

        $this->put(route('profile.update'), ['phone' => '555-0202'])
            ->assertForbidden();

        $this->assertSame('555-0101', $user->fresh()->phone);
        $this->assertNotNull($user->fresh()->profile_completed_at);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('555-0101')
            ->assertDontSee('Save profile once');
    }

    public function test_staff_profiles_remain_editable(): void
    {
        $librarian = User::factory()->create([
            'role' => 'librarian',
            'member_id' => 'LIB-PROFILE-EDIT',
        ]);

        $this->actingAs($librarian)
            ->put(route('profile.update'), ['phone' => '555-0303'])
            ->assertRedirect(route('profile.edit'));

        $this->put(route('profile.update'), ['phone' => '555-0404'])
            ->assertRedirect(route('profile.edit'));

        $this->assertSame('555-0404', $librarian->fresh()->phone);
        $this->assertNull($librarian->fresh()->profile_completed_at);
    }

    public function test_admin_can_edit_their_profile_multiple_times(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'member_id' => 'ADMIN-PROFILE-EDIT',
        ]);

        $this->actingAs($admin)
            ->put(route('profile.update'), ['phone' => '555-0505'])
            ->assertRedirect(route('profile.edit'));

        $this->put(route('profile.update'), ['phone' => '555-0606'])
            ->assertRedirect(route('profile.edit'));

        $this->assertSame('555-0606', $admin->fresh()->phone);
        $this->assertNull($admin->fresh()->profile_completed_at);
    }

    public function test_profile_update_rejects_invalid_photos_without_changing_profile_data(): void
    {
        Storage::fake('local');
        $user = User::factory()->create([
            'role' => 'librarian',
            'member_id' => 'LIB-PROFILE-1',
            'name' => 'Existing Name',
        ]);
        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => 'Changed Name',
                'phone' => '555-0999',
                'profile_photo' => UploadedFile::fake()->create('not-an-image.txt', 2, 'text/plain'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['profile_photo']);

        $this->assertSame('Existing Name', $user->fresh()->name);
        $this->assertNull($user->fresh()->phone);
        $this->assertNull($user->fresh()->profile_photo_path);
        Storage::disk('local')->assertDirectoryEmpty('profile-photos');
    }

    public function test_catalogue_displays_a_profile_link_for_authenticated_users(): void
    {
        $user = User::factory()->create([
            'role' => 'student',
            'member_id' => 'STU-PROFILE-3',
            'name' => 'Profile Link Student',
        ]);

        $this->actingAs($user)
            ->get(route('catalogue'))
            ->assertOk()
            ->assertSee(route('profile.edit'), false)
            ->assertSee('Profile Link Student')
            ->assertSee('My Profile')
            ->assertSee('ABOUT')
            ->assertDontSee('About Our Library')
            ->assertSee('href="#about-library"', false)
            ->assertSee('Check copy availability and manage reservations.')
            ->assertSee('Logout')
            ->assertDontSee('Logout (student)');
    }
}
