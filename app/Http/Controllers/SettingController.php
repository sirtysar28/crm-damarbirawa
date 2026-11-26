<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\SettingsMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function __construct(private readonly SettingsMailer $mailer) {}

    public function index()
    {
        return view('settings.index', ['settings' => Setting::allSettings()]);
    }

    public function update(Request $request)
    {
        $section = $request->input('section');

        return match ($section) {
            'general' => $this->updateGeneral($request),
            'logo' => $this->updateLogo($request),
            'smtp' => $this->updateSmtp($request),
            'security' => $this->updateSecurity($request),
            'signature' => $this->updateSignature($request),
            default => back()->withErrors(['error' => 'Section tidak dikenal.']),
        };
    }

    private function updateGeneral(Request $request)
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:191'],
            'company_tagline' => ['nullable', 'string', 'max:191'],
            'company_email' => ['nullable', 'email'],
            'company_phone' => ['nullable', 'string', 'max:30'],
            'company_address' => ['nullable', 'string'],
            'company_city' => ['nullable', 'string', 'max:100'],
            'company_website' => ['nullable', 'string', 'max:191'],
            'director_name' => ['nullable', 'string', 'max:191'],
            'bank_name' => ['nullable', 'string', 'max:50'],
            'bank_account' => ['nullable', 'string', 'max:50'],
            'bank_holder' => ['nullable', 'string', 'max:191'],
        ]);

        foreach ($data as $key => $value) {
            Setting::set($key, $value);
        }

        ActivityLog::log('update', 'settings', 'Memperbarui pengaturan umum');

        return back()->with('success', 'Pengaturan umum tersimpan.');
    }

    private function updateLogo(Request $request)
    {
        $request->validate([
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,svg,webp,ico', 'max:1024'],
        ], [
            'logo.image' => 'File logo harus berupa gambar.',
            'logo.mimes' => 'Format logo harus PNG, JPG, SVG, atau WEBP.',
            'logo.max' => 'Ukuran logo maksimal 2MB.',
            'favicon.file' => 'File favicon tidak valid.',
            'favicon.mimes' => 'Format favicon harus PNG, JPG, SVG, WEBP, atau ICO.',
            'favicon.max' => 'Ukuran favicon maksimal 1MB.',
        ]);

        $updated = [];

        // SECURITY: whitelist image extensions only, random filename,
        // stored outside webroot in storage/app/public — mencegah upload
        // webshell (php2shell) karena file PHP tidak diizinkan & tidak
        // pernah dieksekusi oleh server.
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('logos', 'public');

            $old = Setting::get('logo_path');
            if ($old) {
                Storage::disk('public')->delete($old);
            }

            Setting::set('logo_path', $path);
            $updated[] = 'logo';
        }

        if ($request->hasFile('favicon')) {
            $path = $request->file('favicon')->store('favicons', 'public');

            $old = Setting::get('favicon_path');
            if ($old) {
                Storage::disk('public')->delete($old);
            }

            Setting::set('favicon_path', $path);
            $updated[] = 'favicon';
        }

        if ($updated === []) {
            return back()->withErrors(['logo' => 'Pilih file logo atau favicon terlebih dahulu.']);
        }

        ActivityLog::log('update', 'settings', 'Mengganti branding: ' . implode(' + ', $updated));

        return back()->with('success', ucfirst(implode(' & ', $updated)) . ' berhasil diperbarui.');
    }

    private function updateSmtp(Request $request)
    {
        $data = $request->validate([
            'smtp_host' => ['required', 'string', 'max:191'],
            'smtp_port' => ['required', 'integer', 'between:1,65535'],
            'smtp_username' => ['required', 'string', 'max:191'],
            'smtp_password' => ['nullable', 'string'], // kosong = tidak diubah
            'smtp_encryption' => ['required', 'in:tls,ssl,none'],
            'smtp_from_address' => ['required', 'email'],
        ]);

        Setting::set('smtp_host', $data['smtp_host']);
        Setting::set('smtp_port', $data['smtp_port']);
        Setting::set('smtp_username', $data['smtp_username']);
        Setting::set('smtp_encryption', $data['smtp_encryption']);
        Setting::set('smtp_from_address', $data['smtp_from_address']);

        if (! empty($data['smtp_password'])) {
            Setting::set('smtp_password', encrypt($data['smtp_password']));
        }

        ActivityLog::log('update', 'settings', 'Memperbarui konfigurasi SMTP');

        return back()->with('success', 'Konfigurasi SMTP tersimpan. Gunakan tombol "Kirim Email Tes" untuk memverifikasi.');
    }

    private function updateSecurity(Request $request)
    {
        $data = $request->validate([
            'otp_enabled' => ['nullable', 'in:0,1'],
        ]);

        $enabled = ($data['otp_enabled'] ?? '0') === '1';

        if ($enabled && ! $this->mailer->isConfigured()) {
            return back()->withErrors(['otp_enabled' => 'Konfigurasi SMTP harus diisi & disimpan dulu sebelum OTP diaktifkan (OTP dikirim via email).']);
        }

        Setting::set('otp_enabled', $enabled ? '1' : '0');
        ActivityLog::log('update', 'settings', 'Verifikasi OTP ' . ($enabled ? 'diaktifkan' : 'dinonaktifkan'));

        return back()->with('success', $enabled
            ? 'Verifikasi OTP login diaktifkan.'
            : 'Verifikasi OTP login dinonaktifkan — captcha tetap aktif.');
    }

    /**
     * Tanda tangan digital untuk laporan — upload gambar (PNG transparan
     * disarankan) dengan validasi ketat sama seperti logo (anti-webshell).
     * Digunakan pada halaman cetak laporan.
     */
    private function updateSignature(Request $request)
    {
        $request->validate([
            'signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'signature_name' => ['nullable', 'string', 'max:191'],
            'signature_title' => ['nullable', 'string', 'max:191'],
        ], [
            'signature.image' => 'File tanda tangan harus berupa gambar.',
            'signature.mimes' => 'Format tanda tangan harus PNG, JPG, atau WEBP (PNG transparan disarankan).',
            'signature.max' => 'Ukuran tanda tangan maksimal 1MB.',
        ]);

        if ($request->filled('signature_name')) {
            Setting::set('signature_name', $request->input('signature_name'));
        }
        if ($request->filled('signature_title')) {
            Setting::set('signature_title', $request->input('signature_title'));
        }

        $updatedMeta = $request->filled('signature_name') || $request->filled('signature_title');

        // Hapus tanda tangan
        if ($request->has('signature_remove')) {
            $old = Setting::get('signature_path');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
            Setting::set('signature_path', '');

            ActivityLog::log('update', 'settings', 'Menghapus tanda tangan digital');

            return back()->with('success', 'Tanda tangan digital dihapus.');
        }

        // Ganti gambar tanda tangan (SECURITY: whitelist gambar + nama acak,
        // disimpan di storage/app/public — di luar webroot)
        if ($request->hasFile('signature')) {
            $path = $request->file('signature')->store('signatures', 'public');

            $old = Setting::get('signature_path');
            if ($old) {
                Storage::disk('public')->delete($old);
            }

            Setting::set('signature_path', $path);

            ActivityLog::log('update', 'settings', 'Mengganti tanda tangan digital');

            return back()->with('success', 'Tanda tangan digital berhasil disimpan.');
        }

        if ($updatedMeta) {
            ActivityLog::log('update', 'settings', 'Memperbarui identitas penandatangan laporan');

            return back()->with('success', 'Identitas penandatangan tersimpan.');
        }

        return back()->withErrors(['signature' => 'Pilih file tanda tangan atau isi nama/jabatan terlebih dahulu.']);
    }

    public function testEmail(Request $request)
    {
        $request->validate(['test_email' => ['required', 'email']]);

        $ok = $this->mailer->sendTemplate(
            $request->input('test_email'),
            'Tes Konfigurasi SMTP — ' . Setting::get('company_name', config('app.name')),
            'emails.test'
        );

        ActivityLog::log('test_email', 'settings', "Kirim email tes ke {$request->input('test_email')}");

        return $ok
            ? back()->with('success', 'Email tes berhasil dikirim! Periksa inbox Anda.')
            : back()->withErrors(['smtp' => 'Gagal mengirim email. Periksa kembali konfigurasi SMTP.']);
    }
}
