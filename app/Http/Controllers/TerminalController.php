<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;

/**
 * Web Terminal (admin only) — untuk hosting tanpa akses SSH/cPanel terminal.
 *
 * Keamanan:
 * - HANYA perintah dalam whitelist yang bisa dijalankan (tidak ada input bebas).
 * - Perintah artisan dieksekusi in-process via Artisan::call() (tanpa shell).
 * - Perintah destruktif (migrate:fresh, composer update) wajib konfirmasi.
 */
class TerminalController extends Controller
{
    /** Whitelist perintah yang tersedia. */
    private const COMMANDS = [
        // ---- Database ----
        'migrate' => ['label' => 'php artisan migrate --force', 'type' => 'artisan', 'cmd' => 'migrate', 'params' => ['--force' => true], 'group' => 'database', 'desc' => 'Jalankan migrasi database yang belum dieksekusi'],
        'migrate_status' => ['label' => 'php artisan migrate:status', 'type' => 'artisan', 'cmd' => 'migrate:status', 'params' => [], 'group' => 'database', 'desc' => 'Lihat status migrasi (sudah/belum)'],
        'migrate_fresh_seed' => ['label' => 'php artisan migrate:fresh --seed --force', 'type' => 'artisan', 'cmd' => 'migrate:fresh', 'params' => ['--seed' => true, '--force' => true], 'group' => 'database', 'desc' => 'HAPUS SEMUA TABEL & re-seed ulang', 'destructive' => true],
        'db_seed' => ['label' => 'php artisan db:seed --force', 'type' => 'artisan', 'cmd' => 'db:seed', 'params' => ['--force' => true], 'group' => 'database', 'desc' => 'Isi ulang data seeder (admin, identitas, contoh)'],

        // ---- Composer ----
        'composer_install' => ['label' => 'composer install --prefer-dist', 'type' => 'composer', 'args' => 'install --no-interaction --prefer-dist', 'group' => 'composer', 'desc' => 'Install dependensi sesuai composer.lock (butuh composer di server)'],
        'composer_install_prod' => ['label' => 'composer install --no-dev -o', 'type' => 'composer', 'args' => 'install --no-dev --optimize-autoloader --no-interaction --prefer-dist', 'group' => 'composer', 'desc' => 'Install versi produksi (ringan, untuk live site)'],
        'composer_dump' => ['label' => 'composer dump-autoload -o', 'type' => 'composer', 'args' => 'dump-autoload --optimize --no-interaction', 'group' => 'composer', 'desc' => 'Optimasi autoloader class'],
        'composer_update' => ['label' => 'composer update', 'type' => 'composer', 'args' => 'update --no-interaction --prefer-dist', 'group' => 'composer', 'desc' => 'Update dependensi ke versi terbaru (ubah composer.lock)', 'destructive' => true],

        // ---- Cache & Optimasi ----
        'optimize' => ['label' => 'php artisan optimize', 'type' => 'artisan', 'cmd' => 'optimize', 'params' => [], 'group' => 'cache', 'desc' => 'Cache config, route & view (untuk produksi)'],
        'optimize_clear' => ['label' => 'php artisan optimize:clear', 'type' => 'artisan', 'cmd' => 'optimize:clear', 'params' => [], 'group' => 'cache', 'desc' => 'Bersihkan semua cache'],
        'storage_link' => ['label' => 'php artisan storage:link', 'type' => 'storagelink', 'cmd' => 'storage:link', 'params' => [], 'group' => 'cache', 'desc' => 'Buat symlink public/storage — otomatis mode fallback bila hosting memblokir symlink'],

        // ---- Informasi ----
        'about' => ['label' => 'php artisan about', 'type' => 'artisan', 'cmd' => 'about', 'params' => [], 'group' => 'info', 'desc' => 'Ringkasan environment aplikasi'],
        'route_list' => ['label' => 'php artisan route:list', 'type' => 'artisan', 'cmd' => 'route:list', 'params' => [], 'group' => 'info', 'desc' => 'Daftar seluruh route aplikasi'],
    ];

    public function index()
    {
        return view('terminal.index', [
            'commands' => self::COMMANDS,
            'checks' => $this->systemChecks(),
            'serverInfo' => $this->serverInfo(),
            'composerBin' => $this->detectComposer(),
            'shellAvailable' => $this->shellAvailable(),
        ]);
    }

    public function run(Request $request): JsonResponse
    {
        $request->validate(['command' => ['required', 'string']]);

        $key = $request->input('command');
        $def = self::COMMANDS[$key] ?? null;

        if ($def === null) {
            return response()->json(['ok' => false, 'output' => "Perintah \"{$key}\" tidak ada di whitelist.\n"]);
        }

        if (! empty($def['destructive']) && $request->input('confirm') !== 'yes') {
            return response()->json(['ok' => false, 'output' => "Perintah destruktif — konfirmasi diperlukan.\n"]);
        }

        @set_time_limit(0);
        @ini_set('memory_limit', '512M');
        $start = microtime(true);

        try {
            if ($def['type'] === 'artisan') {
                Artisan::call($def['cmd'], $def['params']);
                $output = Artisan::output();
                $ok = true;
            } elseif ($def['type'] === 'storagelink') {
                [$ok, $output] = $this->linkStorage();
            } else {
                [$ok, $output] = $this->runComposer($def['args']);
            }
        } catch (\Throwable $e) {
            $ok = false;
            $output = 'Error: ' . $e->getMessage();
        }

        $duration = round((microtime(true) - $start) * 1000);
        $output .= "\n— selesai dalam {$duration} ms " . ($ok ? '✓' : '✗ gagal');

        ActivityLog::log('terminal', 'terminal', "Jalankan: {$def['label']}" . ($ok ? '' : ' (GAGAL)'));

        return response()->json(['ok' => $ok, 'output' => $output, 'label' => $def['label']]);
    }

    /**
     * storage:link yang toleran terhadap restriksi hosting.
     *
     * Banyak shared hosting memasukkan symlink() & exec() ke disable_functions,
     * sehingga artisan storage:link crash: "Call to undefined function
     * Illuminate\Filesystem\exec()". Aplikasi ini punya route fallback
     * /storage/{path} — jadi logo & favicon tetap berfungsi tanpa symlink.
     *
     * @return array{0: bool, 1: string}
     */
    private function linkStorage(): array
    {
        $link = public_path('storage');
        $target = storage_path('app/public');

        if (! is_dir($target)) {
            @mkdir($target, 0775, true);
        }

        if (is_link($link)) {
            return [true, "public/storage sudah menjadi symlink → ".readlink($link)."\nMode cepat: file dilayani langsung oleh webserver. Tidak perlu apa-apa."];
        }

        if (file_exists($link)) {
            return [true, "public/storage sudah ada sebagai folder/file nyata — file dilayani langsung.\n(isi dengan salinan storage/app/public bila kosong)"];
        }

        if (function_exists('symlink')) {
            try {
                if (@symlink($target, $link)) {
                    return [true, "Symlink dibuat ✓  public/storage → storage/app/public\nLogo & favicon kini dilayani langsung oleh webserver (mode tercepat)."];
                }
                $err = error_get_last()['message'] ?? 'tidak diketahui';
            } catch (\Throwable $e) {
                $err = $e->getMessage();
            }

            return [false, "Gagal membuat symlink: {$err}\n".self::STORAGE_FALLBACK_NOTE];
        }

        return [true,
            "symlink() & exec() dinonaktifkan server (disable_functions) — symlink TIDAK bisa dibuat.\n"
            .self::STORAGE_FALLBACK_NOTE];
    }

    private const STORAGE_FALLBACK_NOTE =
        "TAPI TENANG — tidak ada yang rusak:\n"
        . "Aplikasi ini punya mode fallback otomatis: URL /storage/... dilayani oleh\n"
        . "route khusus yang membaca file langsung dari storage/app/public (tetap di\n"
        . "luar webroot — aman dari webshell). Logo & favicon akan tampil normal.\n";

    /** @return array{0: bool, 1: string} */
    private function runComposer(string $args): array
    {
        if (! $this->shellAvailable()) {
            return [false, "Fungsi proc_open/exec dinonaktifkan hosting — composer tidak bisa dijalankan dari web.\n".
                "Solusi: gunakan menu 'PHP Composer' / 'Setup PHP App' di cPanel, atau upload folder vendor dari lokal."];
        }

        $bin = $this->detectComposer();

        if ($bin === null) {
            return [false, "Composer tidak ditemukan di server.\n".
                "Solusi: upload file composer.phar ke folder root proyek (sejajar file artisan),\n".
                "atau gunakan menu 'PHP Composer' bawaan cPanel."];
        }

        $command = $this->escapeCommand($bin) . ' ' . $args . ' --working-dir=' . escapeshellarg(base_path()) . ' 2>&1';

        $result = Process::timeout(900)->run($command);

        return [$result->successful(), $result->output()];
    }

    private function detectComposer(): ?string
    {
        // 1) composer.phar di root proyek
        $phar = base_path('composer.phar');
        if (is_file($phar)) {
            return escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($phar);
        }

        // 2) lokasi umum di shared hosting / server
        $candidates = [
            '/usr/local/bin/composer',
            '/opt/cpanel/composer/bin/composer',
            '/opt/cpanel/ea-php-common/root/usr/local/bin/composer',
            getenv('HOME') . '/bin/composer',
            getenv('HOME') . '/.composer/composer.phar',
            '/usr/bin/composer',
        ];
        foreach ($candidates as $path) {
            if ($path && is_file($path)) {
                return escapeshellarg($path);
            }
        }

        // 3) coba resolve via PATH
        if ($this->shellAvailable()) {
            $which = Process::timeout(10)->run('which composer 2>/dev/null');
            $found = trim($which->output());
            if ($found !== '' && is_file($found)) {
                return escapeshellarg($found);
            }
        }

        return null;
    }

    private function shellAvailable(): bool
    {
        return function_exists('proc_open');
    }

    private function escapeCommand(string $bin): string
    {
        return $bin; // sudah di-escape saat deteksi
    }

    /** @return array<string, array{bool, string}> */
    private function systemChecks(): array
    {
        $extensions = ['openssl', 'pdo', 'pdo_mysql', 'mbstring', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo', 'gd', 'curl', 'dom', 'filter', 'session'];

        $checks = [];
        $checks['PHP ≥ 8.2 (sekarang ' . PHP_VERSION . ')'] = [version_compare(PHP_VERSION, '8.2.0', '>='), 'Versi PHP memenuhi syarat Laravel'];
        foreach ($extensions as $ext) {
            $checks["Ekstensi php-{$ext}"] = [extension_loaded($ext), $ext === 'gd' ? 'Untuk captcha & ikon' : 'Dibutuhkan Laravel/CRM'];
        }
        $checks['Folder storage/ bisa ditulis'] = [is_writable(storage_path()), 'Log, cache & upload'];
        $checks['bootstrap/cache/ bisa ditulis'] = [is_writable(base_path('bootstrap/cache')), 'Cache config & route'];
        $checks['Koneksi database (' . config('database.default') . ')'] = [$this->dbOk(), 'Cek kredensial di .env'];

        // Penyajian file storage: symlink cepat, atau fallback route otomatis
        $hasLink = is_link(public_path('storage')) && is_dir(public_path('storage'));
        $checks['Penyajian file storage (logo/favicon)'] = [
            true,
            $hasLink
                ? 'Symlink aktif — dilayani webserver (tercepat)'
                : 'Tanpa symlink — fallback route /storage aktif otomatis (aman di hosting yang memblokir symlink)',
        ];

        return $checks;
    }

    private function dbOk(): bool
    {
        try {
            if (config('database.default') === 'sqlite') {
                return file_exists(database_path('database.sqlite'));
            }
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s', config('database.connections.mysql.host'), config('database.connections.mysql.port'), config('database.connections.mysql.database'));
            new \PDO($dsn, config('database.connections.mysql.username'), config('database.connections.mysql.password'), [\PDO::ATTR_TIMEOUT => 3]);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return array<string, string> */
    private function serverInfo(): array
    {
        $diskFree = @disk_free_space(base_path());
        $diskTotal = @disk_total_space(base_path());

        return [
            'PHP' => PHP_VERSION . ' (' . php_sapi_name() . ')',
            'Laravel' => \Illuminate\Foundation\Application::VERSION,
            'Environment' => config('app.env') . (config('app.debug') ? ' (debug ON ⚠)' : ''),
            'Max execution time' => (string) (ini_get('max_execution_time') ?: '0 (tanpa batas)'),
            'Memory limit' => (string) ini_get('memory_limit'),
            'Upload max size' => (string) ini_get('upload_max_filesize'),
            'proc_open (shell)' => $this->shellAvailable() ? 'Tersedia ✓' : 'Dinonaktifkan ✗',
            'Disk space' => $diskFree !== false && $diskTotal > 0
                ? sprintf('%.1f GB dari %.1f GB tersisa', $diskFree / 1073741824, $diskTotal / 1073741824)
                : 'tidak diketahui',
            'Document root' => public_path(),
        ];
    }
}
