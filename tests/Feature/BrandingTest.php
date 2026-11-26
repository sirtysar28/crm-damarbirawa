<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@test.com',
            'password' => 'Password123', 'role' => 'admin', 'is_active' => true,
        ]);

        Storage::fake('public');
    }

    public function test_admin_can_upload_favicon(): void
    {
        $file = UploadedFile::fake()->image('favicon.png', 512, 512);

        $res = $this->actingAs($this->admin)
            ->post('/settings', [
                'section' => 'logo',
                'favicon' => $file,
            ]);

        $res->assertRedirect()->assertSessionHas('success');

        $path = Setting::get('favicon_path');
        $this->assertNotNull($path);
        $this->assertStringStartsWith('favicons/', $path);
        Storage::disk('public')->assertExists($path);

        // Halaman memuat link favicon kustom
        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('rel="icon"', false)
            ->assertSee('storage/' . $path);
    }

    public function test_favicon_replaces_old_file(): void
    {
        Setting::set('favicon_path', 'favicons/lama.png');
        Storage::disk('public')->put('favicons/lama.png', 'x');

        $this->actingAs($this->admin)
            ->post('/settings', [
                'section' => 'logo',
                'favicon' => UploadedFile::fake()->image('baru.png', 192, 192),
            ]);

        Storage::disk('public')->assertMissing('favicons/lama.png');
        $this->assertNotSame('favicons/lama.png', Setting::get('favicon_path'));
    }

    public function test_manifest_uses_favicon_when_set(): void
    {
        // Default: ikon DBK statis
        $default = $this->getJson('/manifest.webmanifest')->assertOk()->json('icons.0.src');
        $this->assertStringContainsString('icon-192.png', $default);

        // Dengan favicon kustom: src mengikuti file upload
        Setting::set('favicon_path', 'favicons/custom.png');
        $custom = $this->getJson('/manifest.webmanifest')->assertOk()->json('icons.0.src');
        $this->assertStringContainsString('favicons/custom.png', $custom);
    }

    public function test_invalid_favicon_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post('/settings', [
                'section' => 'logo',
                'favicon' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors('favicon');
    }
}
