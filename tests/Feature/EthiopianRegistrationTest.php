<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EthiopianRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function register(array $overrides = [])
    {
        return $this->post(route('register.post'), array_merge([
            'name' => 'Abebe', 'email' => 'abebe@example.com', 'member_id' => 'STU-500',
            'department' => 'Computer Science', 'phone_country' => 'Ethiopia',
            'phone_country_code' => '+251', 'phone' => '0712345678', 'national_id' => '1234 5678 9012',
            'password' => 'secret1234', 'password_confirmation' => 'secret1234',
        ], $overrides));
    }

    public function test_safaricom_number_and_national_id_are_accepted_and_stored_encrypted(): void
    {
        $this->register()->assertSessionHasNoErrors();

        $student = User::where('email', 'abebe@example.com')->firstOrFail();
        $this->assertSame('123456789012', $student->national_id);
        $this->assertNotSame('123456789012', $student->getRawOriginal('national_id'));
    }

    public function test_invalid_ethiopian_phone_and_short_national_id_are_rejected(): void
    {
        $this->register(['phone' => '0812345678', 'national_id' => '12345'])
            ->assertSessionHasErrors(['phone', 'national_id']);
    }

    public function test_a_national_id_can_only_be_registered_once(): void
    {
        $this->register();

        $this->register(['email' => 'other@example.com', 'member_id' => 'STU-501'])
            ->assertSessionHasErrors('national_id');
    }

    public function test_a_phone_number_can_only_be_registered_once(): void
    {
        $this->register();

        $this->register([
            'email' => 'other-phone@example.com',
            'member_id' => 'STU-502',
            'national_id' => '987654321098',
        ])->assertSessionHasErrors('phone');

        $this->assertDatabaseMissing('users', ['email' => 'other-phone@example.com']);
    }

    public function test_a_student_can_upload_a_profile_photo_during_registration(): void
    {
        Storage::fake('local');
        $photo = UploadedFile::fake()->createWithContent(
            'student.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC')
        );

        $this->register(['profile_photo' => $photo])->assertSessionHasNoErrors();

        $student = User::where('email', 'abebe@example.com')->firstOrFail();
        $this->assertNotNull($student->profile_photo_path);
        Storage::disk('local')->assertExists($student->profile_photo_path);
    }
}
