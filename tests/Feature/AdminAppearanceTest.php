<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAppearanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_set_and_remove_the_inside_page_background(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'member_id' => 'ADM-BACKGROUND-1']);
        $image = UploadedFile::fake()->createWithContent(
            'library-background.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC')
        );

        $this->actingAs($admin)
            ->post(route('admin.appearance.update'), ['background_image' => $image])
            ->assertRedirect()
            ->assertSessionHas('success');

        $path = AppSetting::where('key', 'inside_pages_background_path')->value('value');
        $this->assertSame('site-backgrounds/inside-pages', $path);
        Storage::disk('local')->assertExists($path);
        $this->get(route('page-background.image'))->assertOk();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('page-background.image'), false)
            ->assertSee('linear-gradient', false);

        $this->delete(route('admin.appearance.remove'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNull(AppSetting::where('key', 'inside_pages_background_path')->value('value'));
        Storage::disk('local')->assertExists($path);
        $this->get(route('page-background.image'))->assertNotFound();
    }

    public function test_non_admin_cannot_change_the_inside_page_background(): void
    {
        Storage::fake('local');
        $librarian = User::factory()->create(['role' => 'librarian', 'member_id' => 'LIB-BACKGROUND-1']);

        $this->actingAs($librarian)
            ->post(route('admin.appearance.update'), [
                'background_image' => UploadedFile::fake()->createWithContent(
                    'background.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC')
                ),
            ])
            ->assertForbidden();

        Storage::disk('local')->assertDirectoryEmpty('site-backgrounds');
    }

    public function test_background_upload_is_limited_to_two_megabytes_and_safe_image_formats(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'member_id' => 'ADM-BACKGROUND-2']);

        $this->actingAs($admin)
            ->from(route('admin.appearance.edit'))
            ->post(route('admin.appearance.update'), [
                'background_image' => UploadedFile::fake()->createWithContent(
                    'too-large.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC').str_repeat('x', 2 * 1024 * 1024)
                ),
            ])
            ->assertRedirect(route('admin.appearance.edit'))
            ->assertSessionHasErrors('background_image');

        $this->post(route('admin.appearance.update'), [
            'background_image' => UploadedFile::fake()->createWithContent('background.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
        ])->assertSessionHasErrors('background_image');
        Storage::disk('local')->assertDirectoryEmpty('site-backgrounds');
    }
}
