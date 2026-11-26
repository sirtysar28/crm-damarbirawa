<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TerminalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@test.com',
            'password' => 'Password123', 'role' => 'admin', 'is_active' => true,
        ]);

        $this->staff = User::create([
            'name' => 'Staff', 'email' => 'staff@test.com',
            'password' => 'Password123', 'role' => 'staff', 'is_active' => true,
        ]);
    }

    public function test_admin_can_open_terminal_page(): void
    {
        $this->actingAs($this->admin)
            ->get('/terminal')
            ->assertOk()
            ->assertSee('Terminal')
            ->assertSee('Cek Syarat Server');
    }

    public function test_staff_cannot_access_terminal(): void
    {
        $this->actingAs($this->staff)->get('/terminal')->assertForbidden();
        $this->actingAs($this->staff)->postJson('/terminal/run', ['command' => 'migrate'])->assertForbidden();
    }

    public function test_admin_can_run_whitelisted_artisan_command(): void
    {
        $res = $this->actingAs($this->admin)
            ->postJson('/terminal/run', ['command' => 'optimize_clear']);

        $res->assertOk()->assertJsonPath('ok', true);
        $this->assertStringContainsString('selesai', $res->json('output'));
    }

    public function test_terminal_page_script_stack_is_rendered(): void
    {
        // Regresi: layout dulu tidak merender @stack("scripts") sehingga tombol terminal
        // tidak punya handler klik ("fitur terminal tidak bisa jalan").
        $res = $this->actingAs($this->admin)->get('/terminal');

        $res->assertOk();
        $this->assertStringContainsString(
            "terminal/run",
            $res->getContent(),
            'Skrip terminal (fetch ke route terminal/run) harus ikut ter-render di halaman',
        );
        $this->assertStringContainsString('term-btn', $res->getContent());
    }

    public function test_storage_link_command_toleran_restriksi_hosting(): void
    {
        // Perintah storage:link tidak boleh crash walau symlink diblokir hosting —
        // jatuh ke penjelasan fallback route dan tetap dilaporkan sukses.
        $res = $this->actingAs($this->admin)
            ->postJson('/terminal/run', ['command' => 'storage_link']);

        $res->assertOk()->assertJsonPath('ok', true);
        $out = $res->json('output');
        $this->assertStringContainsString('storage/app/public', $out);
    }

    public function test_storage_fallback_route_serves_and_blocks(): void
    {
        Storage::disk('public')->put('branding/logo-test.png', file_get_contents(public_path('icons/icon-192.png')));
        Storage::disk('public')->put('evil/shell.php', '<?php echo 1;');

        // File sah tersaji dengan content-type benar + header cache
        // (Symfony menormalisasi urutan directive Cache-Control)
        $this->get('/storage/branding/logo-test.png')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('max-age=86400',
            $this->get('/storage/branding/logo-test.png')->headers->get('Cache-Control'));

        // Skrip PHP dari storage WAJIB ditolak (anti-webshell)
        $this->get('/storage/evil/shell.php')->assertNotFound();
        $this->get('/storage/evil/shell.pht')->assertNotFound();
        $this->get('/storage/.htaccess')->assertNotFound();

        // File tidak ada → 404
        $this->get('/storage/tidak-ada.png')->assertNotFound();
    }

    public function test_unknown_command_rejected(): void
    {
        $res = $this->actingAs($this->admin)
            ->postJson('/terminal/run', ['command' => 'rm -rf /']);

        $res->assertOk()->assertJsonPath('ok', false);
    }

    public function test_destructive_command_requires_confirmation(): void
    {
        $res = $this->actingAs($this->admin)
            ->postJson('/terminal/run', ['command' => 'migrate_fresh_seed']);

        $res->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJson(['output' => "Perintah destruktif — konfirmasi diperlukan.\n"]);
    }
}
