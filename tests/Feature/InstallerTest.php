<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class InstallerTest extends TestCase
{
    private string $tmpEnv;
    private string $tmpLock;
    private string $tmpSqlite;

    protected function setUp(): void
    {
        parent::setUp();

        // Arahkan installer ke file sementara — .env lokal tidak tersentuh
        $this->tmpEnv = storage_path('app/test-installer.env');
        $this->tmpLock = storage_path('app/test-installer.lock');
        $this->tmpSqlite = storage_path('app/test-installer.sqlite');

        foreach ([$this->tmpEnv, $this->tmpLock, $this->tmpSqlite] as $f) {
            @unlink($f);
        }

        config([
            'installer.env_path' => $this->tmpEnv,
            'installer.lock_path' => $this->tmpLock,
        ]);
    }

    protected function tearDown(): void
    {
        foreach ([$this->tmpEnv, $this->tmpLock, $this->tmpSqlite] as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    public function test_all_routes_redirect_to_installer_when_not_installed(): void
    {
        $this->get('/dashboard')->assertRedirect(route('install.welcome'));
        $this->get('/login')->assertRedirect(route('install.welcome'));
        $this->get('/install')->assertOk()->assertSee('Syarat Server');
    }

    public function test_installer_locked_after_install(): void
    {
        file_put_contents($this->tmpLock, now()->toIso8601String());

        $this->get('/install')->assertRedirect(route('login'));
        $this->post('/install/run', [])->assertRedirect(route('login'));
    }

    public function test_requirements_page_shows_checks(): void
    {
        $this->get('/install')
            ->assertOk()
            ->assertSee('PHP')
            ->assertSee('Lanjut ke Database');
    }

    public function test_database_step_validates_input(): void
    {
        $this->post('/install/database', [
            'db_connection' => 'sqlite',
            'db_database' => 'testing.sqlite',
        ])->assertOk()->assertSee('Akun Administrator'); // lanjut ke langkah 3

        $this->post('/install/database', [
            'db_connection' => 'mysql',
            // host/port/user kosong → gagal validasi
        ])->assertSessionHasErrors(['db_host', 'db_port', 'db_database', 'db_username']);
    }

    public function test_full_install_flow_with_sqlite(): void
    {
        // Langkah 3 data lengkap (db sqlite + admin)
        $payload = [
            'db_connection' => 'sqlite',
            'db_database' => ':memory:',
            'db_host' => '', 'db_port' => '', 'db_username' => '', 'db_password' => '',
            'app_name' => 'DBK CRM',
            'app_url' => 'https://crm.test',
            'company_name' => 'PT. DAMAR BIRAWA KARYA',
            'admin_name' => 'Hendro Permana',
            'admin_email' => 'boss@dbk.test',
            'admin_password' => 'Rahasia123!',
            'admin_password_confirmation' => 'Rahasia123!',
            'demo_data' => '1',
        ];

        // Konfirmasi install (halaman tinjau)
        $this->post('/install/account', $payload)
            ->assertOk()
            ->assertSee('Mulai Install');

        // Jalankan install
        $this->post('/install/run', $payload)
            ->assertOk()
            ->assertSee('Install Berhasil');

        // .env ditulis dengan APP_KEY
        $env = file_get_contents($this->tmpEnv);
        $this->assertStringContainsString('APP_KEY=base64:', $env);
        $this->assertStringContainsString('DB_CONNECTION=sqlite', $env);

        // Lock terpasang → installer terkunci
        $this->assertFileExists($this->tmpLock);
        $this->get('/install')->assertRedirect(route('login'));

        // Database pada koneksi installer: admin custom + identitas + demo
        $this->assertSame(1, User::on('installer')->where('email', 'boss@dbk.test')->where('role', 'admin')->count());
        $this->assertSame('PT. DAMAR BIRAWA KARYA', Setting::on('installer')->where('key', 'company_name')->value('value'));
        $this->assertGreaterThan(0, \App\Models\Client::on('installer')->count()); // demo data ikut
    }
}
