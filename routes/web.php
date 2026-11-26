<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\PenawaranController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TerminalController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// ---------- Fallback penyajian file storage (logo/favicon) ----------
// Dihosting yang memblokir symlink() & exec() (disable_functions — umum di shared
// hosting), public/storage tidak bisa dibuat. Route ini mengambil alih URL
// /storage/... dan menyajikan file langsung dari storage/app/public — file tetap
// di LUAR webroot (desain anti-webshell tetap aman). Bila symlink berhasil dibuat,
// webserver menyajikan file asli lebih dulu & route ini tidak pernah terpakai.
Route::get('/storage/{path}', function (string $path) {
    $path = str_replace(["\\", "\0"], '', $path);

    // Defense-in-depth: jangan pernah sajikan skrip/eksekutabel/dotfile dari storage
    if (preg_match('/\.(php\d?|phtml|phar|pht|cgi|pl|py|sh|htaccess)$/i', $path)
        || str_contains($path, '/.')) {
        abort(404);
    }

    abort_unless(Storage::disk('public')->exists($path), 404);

    return response()->file(Storage::disk('public')->path($path), [
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('path', '.*')->name('storage.fallback');

// ---------- Installer (hanya aktif saat aplikasi belum ter-install) ----------
Route::prefix('install')->name('install.')->group(function () {
    Route::get('/', [InstallController::class, 'welcome'])->name('welcome');
    Route::get('/database', [InstallController::class, 'databaseForm'])->name('database');
    Route::post('/database', [InstallController::class, 'database'])->name('database.post');
    Route::post('/account', [InstallController::class, 'account'])->name('account');
    Route::post('/run', [InstallController::class, 'run'])->name('run');
    Route::post('/test-db', [InstallController::class, 'testDb'])->name('test-db');
});

// ---------- Guest (auth) ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/captcha', [AuthController::class, 'captchaImage'])->name('captcha.refresh');

    Route::get('/otp', [AuthController::class, 'showOtp'])->name('otp.show');
    Route::post('/otp', [AuthController::class, 'verifyOtp'])->name('otp.verify')->middleware('throttle:10,1');
    Route::post('/otp/resend', [AuthController::class, 'resendOtp'])->name('otp.resend')->middleware('throttle:5,1');
});

// ---------- Authenticated ----------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('clients', ClientController::class);
    Route::resource('leads', LeadController::class);

    // Dokumen resmi — penawaran & invoice (cetak PNW/RAB/REKAP/INV/KWT)
    Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
    Route::get('invoices/{invoice}/kwitansi', [InvoiceController::class, 'kwitansi'])->name('invoices.kwitansi');
    Route::resource('invoices', InvoiceController::class);

    Route::get('penawarans/{penawaran}/print', [PenawaranController::class, 'print'])->name('penawarans.print');
    Route::get('penawarans/{penawaran}/export', [PenawaranController::class, 'export'])->name('penawarans.export');
    Route::resource('penawarans', PenawaranController::class);

    Route::resource('expenses', ExpenseController::class);

    // ---------- Laporan ----------
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('penjualan', [ReportController::class, 'penjualan'])->name('penjualan');
        Route::get('pengeluaran', [ReportController::class, 'pengeluaran'])->name('pengeluaran');
        Route::get('pendapatan', [ReportController::class, 'pendapatan'])->name('pendapatan'); // Pengeluaran vs Pendapatan
        Route::get('prospek', [ReportController::class, 'prospek'])->name('prospek');
        Route::get('absensi', [ReportController::class, 'absensi'])->name('absensi');
    });

    // ---------- Tugas (pimpinan → pegawai) ----------
    Route::post('tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    Route::resource('tasks', TaskController::class);

    // ---------- Karyawan & Absensi ----------
    Route::resource('employees', EmployeeController::class);
    Route::resource('attendances', AttendanceController::class)->except(['show']);

    // ---------- Kalender aktivitas ----------
    Route::get('kalender', [CalendarController::class, 'index'])->name('calendar.index');

    // Admin only
    Route::middleware('can:admin')->group(function () {
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/test-email', [SettingController::class, 'testEmail'])->name('settings.test-email');

        // Web Terminal — composer & migrasi tanpa SSH (khusus admin)
        Route::get('/terminal', [TerminalController::class, 'index'])->name('terminal.index');
        Route::post('/terminal/run', [TerminalController::class, 'run'])->name('terminal.run')->middleware('throttle:30,1');
    });
});

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

// PWA — manifest dinamis (ikon mengikuti favicon admin) & halaman fallback offline
Route::get('/manifest.webmanifest', ManifestController::class)->name('manifest');
Route::view('/offline', 'offline')->name('offline');
