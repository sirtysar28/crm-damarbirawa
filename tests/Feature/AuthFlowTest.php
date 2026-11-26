<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Test Admin',
            'email' => 'test@example.com',
            'password' => 'Password123',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_shows_login_page_with_captcha(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('captcha-image', false)
            ->assertSee('refresh-captcha', false)
            ->assertSee('page-loader', false);
    }

    public function test_rejects_login_with_wrong_captcha(): void
    {
        $this->withSession([
            'captcha_hash' => hash('sha256', 'ABCDE'),
            'captcha_expires' => now()->addMinutes(10)->timestamp,
        ])->post('/login', [
            'email' => 'test@example.com',
            'password' => 'Password123',
            'captcha' => 'WRONG',
        ])->assertSessionHasErrors('captcha');

        $this->assertGuest();
    }

    public function test_rejects_login_with_wrong_password(): void
    {
        $this->withSession([
            'captcha_hash' => hash('sha256', 'XK7P2'),
            'captcha_expires' => now()->addMinutes(10)->timestamp,
        ])->post('/login', [
            'email' => 'test@example.com',
            'password' => 'WrongPassword',
            'captcha' => 'XK7P2',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logs_in_directly_when_otp_disabled(): void
    {
        // Default seeder: otp_enabled = 0
        Setting::set('otp_enabled', '0');

        $response = $this->withSession([
            'captcha_hash' => hash('sha256', 'XK7P2'),
            'captcha_expires' => now()->addMinutes(10)->timestamp,
        ])->post('/login', [
            'email' => 'test@example.com',
            'password' => 'Password123',
            'captcha' => 'XK7P2',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->user);
        $this->assertSame(0, OtpCode::where('user_id', $this->user->id)->count());
    }

    public function test_logs_in_through_captcha_and_otp_flow(): void
    {
        Setting::set('otp_enabled', '1');

        $response = $this->withSession([
            'captcha_hash' => hash('sha256', 'XK7P2'),
            'captcha_expires' => now()->addMinutes(10)->timestamp,
        ])->post('/login', [
            'email' => 'test@example.com',
            'password' => 'Password123',
            'captcha' => 'XK7P2',
        ]);

        $response->assertRedirect(route('otp.show'));

        $otp = OtpCode::where('user_id', $this->user->id)
            ->whereNull('consumed_at')->latest()->first();

        $this->assertNotNull($otp);
        $this->assertSame(6, strlen($otp->code));

        // OTP page renders
        $this->get(route('otp.show'))->assertOk()->assertSee('otp-form');

        // Verify OTP
        $this->followingRedirects()->post('/otp', ['otp' => $otp->code])->assertOk();

        $this->assertAuthenticatedAs($this->user);
        $this->assertNotNull($otp->fresh()->consumed_at);
    }

    public function test_rejects_wrong_otp(): void
    {
        OtpCode::create([
            'user_id' => $this->user->id,
            'code' => '123456',
            'purpose' => 'login',
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->withSession([
            'captcha_hash' => hash('sha256', 'XK7P2'),
            'captcha_expires' => now()->addMinutes(10)->timestamp,
            'otp_user_id' => $this->user->id,
            'otp_purpose' => 'login',
        ])->post('/otp', ['otp' => '999999'])
            ->assertSessionHasErrors('otp');

        $this->assertGuest();
    }

    public function test_dashboard_blocked_for_guests(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_renders_for_authenticated_users(): void
    {
        $this->actingAs($this->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('revenue-chart', false)
            ->assertSee('venn-diagram', false)
            ->assertSee('data-countup', false)
            ->assertSee('page-loader', false);
    }

    public function test_otp_cannot_be_enabled_without_smtp(): void
    {
        // SMTP belum diisi
        Setting::set('smtp_host', null);
        Setting::set('smtp_username', null);

        $this->actingAs($this->user)
            ->post('/settings', ['section' => 'security', 'otp_enabled' => '1'])
            ->assertSessionHasErrors('otp_enabled');

        $this->assertSame('0', Setting::get('otp_enabled', '0'));
    }

    public function test_otp_can_be_toggled_via_settings_when_smtp_ready(): void
    {
        Setting::set('smtp_host', 'smtp.example.com');
        Setting::set('smtp_username', 'user@example.com');

        $this->actingAs($this->user)
            ->post('/settings', ['section' => 'security', 'otp_enabled' => '1'])
            ->assertRedirect();

        $this->assertSame('1', Setting::get('otp_enabled'));
    }

    public function test_settings_shows_smtp_logo_and_test_email_for_admin(): void
    {
        $this->actingAs($this->user)
            ->get('/settings')
            ->assertOk()
            ->assertSee('Konfigurasi SMTP')
            ->assertSee('Logo & Favicon')
            ->assertSee('Kirim Email Tes');
    }

    public function test_updates_smtp_settings_encrypted(): void
    {
        $this->actingAs($this->user)
            ->post('/settings', [
                'section' => 'smtp',
                'smtp_host' => 'smtp.example.com',
                'smtp_port' => '587',
                'smtp_username' => 'user@example.com',
                'smtp_password' => 'secret123',
                'smtp_encryption' => 'tls',
                'smtp_from_address' => 'noreply@example.com',
            ])->assertRedirect();

        $this->assertSame('smtp.example.com', Setting::get('smtp_host'));
        $this->assertSame('secret123', decrypt(Setting::get('smtp_password')));
    }

    public function test_rejects_php_file_disguised_as_logo(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('shell.php', 100, 'application/x-php');

        $this->actingAs($this->user)
            ->post('/settings', ['section' => 'logo', 'logo' => $file])
            ->assertSessionHasErrors('logo');

        $this->assertNull(Setting::get('logo_path'));
    }

    public function test_accepts_valid_logo_with_random_safe_filename(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('logo-baru.png', 200, 200);

        $this->actingAs($this->user)
            ->post('/settings', ['section' => 'logo', 'logo' => $file])
            ->assertRedirect();

        $path = Setting::get('logo_path');

        $this->assertNotNull($path);
        $this->assertStringEndsWith('.png', $path);
        $this->assertStringNotContainsString('logo-baru', $path); // random name, no user input

        Storage::disk('public')->assertExists($path);
    }
}
