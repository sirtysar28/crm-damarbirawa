<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Web Installer — mempermudah deploy ke cPanel tanpa terminal.
 *
 * Alur: Syarat Server → Database → Aplikasi & Admin → Install.
 * Semua kredensial dikirim per-langkah sebagai hidden input (stateless,
 * tidak disimpan di session) dan hanya ditulis ke .env pada langkah
 * terakhir.
 */
class InstallController extends Controller
{
    // =====================================================================
    // LANGKAH 1 — Syarat server
    // =====================================================================
    public function welcome()
    {
        return view('install.requirements', [
            'checks' => $this->requirements(),
            'allPass' => ! in_array(false, array_column($this->requirements(), 0), true),
        ]);
    }

    public function databaseForm()
    {
        return view('install.database');
    }

    // =====================================================================
    // LANGKAH 2 — Database
    // =====================================================================
    public function database(Request $request)
    {
        $input = $this->stripEmpty($request);
        $data = validator($input, [
            'db_connection' => ['required', 'in:mysql,sqlite'],
            'db_host' => ['required_unless:db_connection,sqlite', 'string', 'max:191'],
            'db_port' => ['required_unless:db_connection,sqlite', 'integer', 'between:1,65535'],
            'db_database' => ['required', 'string', 'max:191'],
            'db_username' => ['required_unless:db_connection,sqlite', 'string', 'max:191'],
            'db_password' => ['nullable', 'string', 'max:191'],
        ])->validate();

        if ($data['db_connection'] === 'mysql' && $this->tryMysql($data) === null) {
            return back()->withErrors(['db_host' => 'Koneksi ke database MySQL gagal. Periksa host, nama database, user & password (pastikan user sudah di-assign ke database di cPanel).'])->withInput();
        }

        return view('install.account', ['db' => $data]);
    }

    public function testDb(Request $request): JsonResponse
    {
        $input = $this->stripEmpty($request);
        $data = validator($input, [
            'db_connection' => ['required', 'in:mysql,sqlite'],
            'db_host' => ['required_unless:db_connection,sqlite', 'string'],
            'db_port' => ['required_unless:db_connection,sqlite', 'integer'],
            'db_database' => ['required', 'string'],
            'db_username' => ['required_unless:db_connection,sqlite', 'string'],
            'db_password' => ['nullable', 'string'],
        ])->validate();

        if ($data['db_connection'] === 'sqlite') {
            return response()->json(['ok' => true, 'message' => 'Mode SQLite — file database akan dibuat otomatis.']);
        }

        $version = $this->tryMysql($data);

        return $version !== null
            ? response()->json(['ok' => true, 'message' => "Berhasil terhubung! MySQL server {$version} — database `{$data['db_database']}` siap."])
            : response()->json(['ok' => false, 'message' => 'Gagal terhubung. Cek: host (umumnya localhost/127.0.0.1), user sudah di-add ke database di menu MySQL Databases, dan password benar.']);
    }

    /** Buang field kosong/null (form HTML selalu mengirim "", middleware mengubahnya jadi null)
     * agar aturan required_unless tidak salah niat untuk field yang tidak relevan. */
    private function stripEmpty(Request $request): array
    {
        return array_filter($request->all(), fn ($v) => $v !== null && $v !== '');
    }

    private function tryMysql(array $data): ?string
    {
        try {
            $pdo = new \PDO(
                sprintf('mysql:host=%s;port=%s;dbname=%s', $data['db_host'], $data['db_port'], $data['db_database']),
                $data['db_username'],
                (string) ($data['db_password'] ?? ''),
                [\PDO::ATTR_TIMEOUT => 5, \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
            );

            return $pdo->query('select version()')->fetchColumn();
        } catch (\Throwable) {
            return null;
        }
    }

    // =====================================================================
    // LANGKAH 3 — Aplikasi & Admin (tampilkan halaman konfirmasi)
    // =====================================================================
    public function account(Request $request)
    {
        $data = validator($this->stripEmpty($request), [
            'db_connection' => ['required', 'in:mysql,sqlite'],
            'db_host' => ['required_unless:db_connection,sqlite', 'string'],
            'db_port' => ['required_unless:db_connection,sqlite', 'integer'],
            'db_database' => ['required', 'string'],
            'db_username' => ['required_unless:db_connection,sqlite', 'string'],
            'db_password' => ['nullable', 'string'],

            'app_name' => ['required', 'string', 'max:100'],
            'app_url' => ['required', 'url', 'max:191'],
            'company_name' => ['required', 'string', 'max:191'],
            'admin_name' => ['required', 'string', 'max:100'],
            'admin_email' => ['required', 'email', 'max:191'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
            'demo_data' => ['nullable', 'boolean'],
        ])->validate();

        return view('install.run', ['data' => $data]);
    }

    // =====================================================================
    // LANGKAH 4 — Eksekusi install
    // =====================================================================
    public function run(Request $request)
    {
        $data = validator($this->stripEmpty($request), [
            'db_connection' => ['required', 'in:mysql,sqlite'],
            'db_host' => ['required_unless:db_connection,sqlite', 'string'],
            'db_port' => ['required_unless:db_connection,sqlite', 'integer'],
            'db_database' => ['required', 'string'],
            'db_username' => ['required_unless:db_connection,sqlite', 'string'],
            'db_password' => ['nullable', 'string'],
            'app_name' => ['required', 'string', 'max:100'],
            'app_url' => ['required', 'url', 'max:191'],
            'company_name' => ['required', 'string', 'max:191'],
            'admin_name' => ['required', 'string', 'max:100'],
            'admin_email' => ['required', 'email', 'max:191'],
            'admin_password' => ['required', 'string', 'min:8'],
            'demo_data' => ['nullable', 'boolean'],
        ])->validate();

        @set_time_limit(0);

        try {
            // 1) Tulis file .env lengkap dengan APP_KEY baru
            $this->writeEnvFile($data);

            // 2) Aktifkan koneksi DB runtime (tanpa perlu reboot server)
            $this->swapDatabaseConfig($data);

            // 3) Migrasi tabel
            Artisan::call('migrate', ['--force' => true]);

            // 4) Data dasar (identitas perusahaan + akun admin dari form)
            $this->seedEssentials($data);

            // 5) Data contoh (opsional)
            if (! empty($data['demo_data'])) {
                Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
            }

            // 6) Symlink public/storage untuk logo & upload
            try {
                Artisan::call('storage:link');
            } catch (\Throwable) {
                // Sebagian hosting tidak mengizinkan symlink — bisa dijalankan
                // ulang nanti dari menu Admin → Terminal.
            }

            // 7) Kunci installer
            file_put_contents($this->lockPath(), now()->toIso8601String());
        } catch (\Throwable $e) {
            return redirect()->route('install.welcome')
                ->withErrors(['install' => 'Install gagal: ' . $e->getMessage()])
                ->withInput();
        }

        return view('install.success', ['data' => $data]);
    }

    // =====================================================================
    // Helper
    // =====================================================================

    private function writeEnvFile(array $data): void
    {
        $key = 'base64:' . base64_encode(random_bytes(32));
        $q = fn (?string $v) => "'" . str_replace("'", "\\'", (string) $v) . "'";

        $env = <<<ENV
        APP_NAME="{$data['app_name']}"
        APP_ENV=production
        APP_KEY={$key}
        APP_DEBUG=false
        APP_URL={$data['app_url']}

        APP_LOCALE=id
        APP_FALLBACK_LOCALE=id
        APP_FAKER_LOCALE=id_ID

        APP_MAINTENANCE_DRIVER=file
        BCRYPT_ROUNDS=12

        LOG_CHANNEL=stack
        LOG_STACK=single
        LOG_LEVEL=error

        DB_CONNECTION={$data['db_connection']}
        ENV;

        if ($data['db_connection'] === 'sqlite') {
            $env .= "\nDB_DATABASE={$q($data['db_database'])}";
        } else {
            $env .= <<<ENV

            DB_HOST={$data['db_host']}
            DB_PORT={$data['db_port']}
            DB_DATABASE={$q($data['db_database'])}
            DB_USERNAME={$q($data['db_username'])}
            DB_PASSWORD={$q($data['db_password'] ?? '')}
            ENV;
        }

        $env .= <<<ENV

        SESSION_DRIVER=file
        SESSION_LIFETIME=120

        CACHE_STORE=file
        QUEUE_CONNECTION=sync

        MAIL_MAILER=log
        MAIL_FROM_ADDRESS="no-reply@{$this->domainOf($data['app_url'])}"
        MAIL_FROM_NAME="{$data['app_name']}"

        FILESYSTEM_DISK=public

        VITE_APP_NAME="{$data['app_name']}"
        ENV;

        if (@file_put_contents($this->envPath(), $env) === false) {
            throw new \RuntimeException('Folder proyek tidak bisa ditulis untuk file .env — cek permission (chmod 755).');
        }
    }

    private function swapDatabaseConfig(array $data): void
    {
        if ($data['db_connection'] === 'sqlite') {
            config([
                'database.default' => 'installer',
                'database.connections.installer' => [
                    'driver' => 'sqlite',
                    'database' => $data['db_database'] === ':memory:' ? ':memory:' : database_path($data['db_database']),
                    'prefix' => '',
                    'foreign_key_constraints' => true,
                ],
            ]);
        } else {
            config([
                'database.default' => 'installer',
                'database.connections.installer' => [
                    'driver' => 'mysql',
                    'host' => $data['db_host'],
                    'port' => $data['db_port'],
                    'database' => $data['db_database'],
                    'username' => $data['db_username'],
                    'password' => $data['db_password'] ?? '',
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '',
                ],
            ]);
        }

        DB::purge('installer');
    }

    private function seedEssentials(array $data): void
    {
        // Identitas resmi (dari arsip DBK) — nama perusahaan dari form installer
        $defaults = [
            'company_name' => $data['company_name'],
            'company_tagline' => 'DESIGN AND PERMIT CONSULTING',
            'company_email' => 'damarbirawakarya@gmail.com',
            'company_phone' => '0812-1928-7585',
            'company_address' => 'JL. Kavling Keuangan Raya, RT.005/001, Kel. Kedaung, Kec. Pamulang, Tangerang Selatan',
            'company_city' => 'Tangerang',
            'company_website' => '',
            'director_name' => 'Hendro Permana',
            'bank_name' => 'BCA',
            'bank_account' => '5040605454',
            'bank_holder' => $data['company_name'],
            'otp_enabled' => '0',
            'smtp_host' => '',
            'smtp_port' => '587',
            'smtp_username' => '',
            'smtp_encryption' => 'tls',
            'smtp_from_address' => 'noreply@' . $this->domainOf($data['app_url']),
        ];
        foreach ($defaults as $k => $v) {
            Setting::set($k, $v);
        }

        // Akun admin dari form installer (email & password milik user sendiri)
        User::updateOrCreate(
            ['email' => $data['admin_email']],
            [
                'name' => $data['admin_name'],
                'password' => $data['admin_password'], // hashed by cast
                'role' => 'admin',
                'is_active' => true,
            ]
        );
    }

    private function domainOf(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST) ?: 'localhost';

        return str_replace('www.', '', $host);
    }

    /** @return array<string, array{bool, string}> */
    private function requirements(): array
    {
        $extensions = ['openssl', 'pdo', 'mbstring', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo', 'gd', 'curl', 'dom', 'filter', 'session'];

        $checks = [];
        $checks['PHP ≥ 8.2 (sekarang ' . PHP_VERSION . ')'] = [version_compare(PHP_VERSION, '8.2.0', '>='), 'Naikkan versi lewat cPanel → Setup PHP App'];
        foreach ($extensions as $ext) {
            $checks["Ekstensi php-{$ext}"] = [extension_loaded($ext), 'Aktifkan di cPanel → Select PHP Version → Extensions'];
        }
        $checks['Ekstensi pdo_mysql (MySQL)'] = [extension_loaded('pdo_mysql'), 'Aktifkan di cPanel → Select PHP Version'];
        $checks['Folder proyek bisa ditulis (.env)'] = [is_writable(base_path()), 'chmod 755 folder proyek'];
        $checks['storage/ bisa ditulis'] = [is_writable(storage_path()), 'chmod -R 775 storage'];
        $checks['bootstrap/cache/ bisa ditulis'] = [is_writable(base_path('bootstrap/cache')), 'chmod -R 775 bootstrap/cache'];

        return $checks;
    }

    private function envPath(): string
    {
        return (string) config('installer.env_path', base_path('.env'));
    }

    private function lockPath(): string
    {
        return (string) config('installer.lock_path', storage_path('app/installed.lock'));
    }
}
