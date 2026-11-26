@extends('layouts.app')
@section('title', 'Pengaturan')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="animate-fade-up">
        <h1 class="font-display text-2xl font-extrabold text-slate-900">Pengaturan Sistem</h1>
        <p class="mt-1 text-sm text-slate-500">Konfigurasi identitas perusahaan, logo, dan SMTP untuk verifikasi OTP.</p>
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/25 bg-emerald-500/10 px-4 py-3 text-sm font-medium text-emerald-600 animate-fade-up">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-600 animate-fade-up">
            <ul class="space-y-0.5">@foreach ($errors->all() as $e)<li>• {{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- ===== GENERAL ===== --}}
    <form method="POST" action="{{ route('settings.update') }}" class="card space-y-5 p-6 animate-fade-up" style="animation-delay: 0.06s">
        @csrf
        <input type="hidden" name="section" value="general">

        <div class="flex items-center gap-3">
            <div class="rounded-xl bg-brand-500/15 p-2.5 text-brand-600 ring-1 ring-brand-500/25">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/></svg>
            </div>
            <div>
                <h2 class="font-display text-sm font-bold text-slate-900">Informasi Umum</h2>
                <p class="text-xs text-slate-500">Identitas perusahaan yang tampil di seluruh aplikasi.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="company_name">Nama Perusahaan *</label>
                <input class="input" type="text" id="company_name" name="company_name" value="{{ old('company_name', $settings['company_name'] ?? '') }}" required>
            </div>
            <div>
                <label class="label" for="company_tagline">Tagline (kop dokumen)</label>
                <input class="input" type="text" id="company_tagline" name="company_tagline" placeholder="DESIGN AND PERMIT CONSULTING" value="{{ old('company_tagline', $settings['company_tagline'] ?? '') }}">
            </div>
            <div>
                <label class="label" for="company_email">Email Perusahaan</label>
                <input class="input" type="email" id="company_email" name="company_email" value="{{ old('company_email', $settings['company_email'] ?? '') }}">
            </div>
            <div>
                <label class="label" for="company_phone">Telepon</label>
                <input class="input" type="tel" id="company_phone" name="company_phone" value="{{ old('company_phone', $settings['company_phone'] ?? '') }}">
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="company_address">Alamat (kop dokumen)</label>
                <input class="input" type="text" id="company_address" name="company_address" value="{{ old('company_address', $settings['company_address'] ?? '') }}">
            </div>
            <div>
                <label class="label" for="company_city">Kota (tanggal surat)</label>
                <input class="input" type="text" id="company_city" name="company_city" placeholder="Tangerang" value="{{ old('company_city', $settings['company_city'] ?? '') }}">
            </div>
            <div>
                <label class="label" for="company_website">Website</label>
                <input class="input" type="text" id="company_website" name="company_website" value="{{ old('company_website', $settings['company_website'] ?? '') }}">
            </div>
            <div>
                <label class="label" for="director_name">Nama Direktur (ttd dokumen)</label>
                <input class="input" type="text" id="director_name" name="director_name" placeholder="Hendro Permana" value="{{ old('director_name', $settings['director_name'] ?? '') }}">
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <p class="label !mb-3">Rekening Bank (invoice &amp; kwitansi)</p>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="label" for="bank_name">Bank</label>
                    <input class="input" type="text" id="bank_name" name="bank_name" placeholder="BCA" value="{{ old('bank_name', $settings['bank_name'] ?? '') }}">
                </div>
                <div>
                    <label class="label" for="bank_account">No. Rekening</label>
                    <input class="input" type="text" id="bank_account" name="bank_account" value="{{ old('bank_account', $settings['bank_account'] ?? '') }}">
                </div>
                <div>
                    <label class="label" for="bank_holder">Atas Nama</label>
                    <input class="input" type="text" id="bank_holder" name="bank_holder" value="{{ old('bank_holder', $settings['bank_holder'] ?? '') }}">
                </div>
            </div>
        </div>

        <div class="flex justify-end"><button type="submit" class="btn-primary">Simpan Umum</button></div>
    </form>

    {{-- ===== KEAMANAN LOGIN (OTP ON/OFF) ===== --}}
    <form method="POST" action="{{ route('settings.update') }}" class="card space-y-5 p-6 animate-fade-up" style="animation-delay: 0.09s">
        @csrf
        <input type="hidden" name="section" value="security">

        <div class="flex items-center gap-3">
            <div class="rounded-xl bg-emerald-500/15 p-2.5 text-emerald-600 ring-1 ring-emerald-500/25">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
            </div>
            <div>
                <h2 class="font-display text-sm font-bold text-slate-900">Keamanan Login</h2>
                <p class="text-xs text-slate-500">Aktifkan/nonaktifkan verifikasi OTP via email setelah captcha &amp; password benar.</p>
            </div>
        </div>

        @error('otp_enabled')
            <div class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-600">{{ $message }}</div>
        @enderror

        <label class="flex cursor-pointer items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-5 transition hover:border-brand-500/40">
            <div>
                <p class="text-sm font-semibold text-slate-700">Verifikasi OTP Login</p>
                <p class="mt-0.5 text-xs leading-relaxed text-slate-500">
                    {{ ($settings['otp_enabled'] ?? '0') === '1'
                        ? 'AKTIF — kode 6 digit dikirim ke email setelah login captcha berhasil. SMTP wajib terkonfigurasi.'
                        : 'NONAKTIF — login cukup email + password + captcha. Kode OTP tidak dikirim.' }}
                </p>
            </div>
            <div class="relative inline-block flex-none">
                <input type="checkbox" name="otp_enabled" value="1" class="peer sr-only"
                       {{ ($settings['otp_enabled'] ?? '0') === '1' ? 'checked' : '' }}>
                <span class="block h-7 w-13 rounded-full bg-slate-600/60 transition-all duration-300 peer-checked:bg-emerald-500 min-w-[52px] p-1">
                    <span class="block h-5 w-5 rounded-full bg-white shadow transition-transform duration-300 peer-checked:translate-x-5"></span>
                </span>
            </div>
        </label>

        <p class="text-xs text-slate-600">Note: mengaktifkan OTP membutuhkan konfigurasi SMTP tersimpan di bawah.</p>

        <div class="flex justify-end"><button type="submit" class="btn-primary">Simpan Keamanan</button></div>
    </form>

    {{-- ===== LOGO ===== --}}
    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="card space-y-5 p-6 animate-fade-up" style="animation-delay: 0.12s">
        @csrf
        <input type="hidden" name="section" value="logo">

        <div class="flex items-center gap-3">
            <div class="rounded-xl bg-cyan-500/15 p-2.5 text-cyan-300 ring-1 ring-cyan-500/25">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M18 6h.008v.008H18V6Zm2.25 12H3.75A1.5 1.5 0 0 1 2.25 16.5v-9A1.5 1.5 0 0 1 3.75 6h16.5a1.5 1.5 0 0 1 1.5 1.5v9a1.5 1.5 0 0 1-1.5 1.5Z"/></svg>
            </div>
            <div>
                <h2 class="font-display text-sm font-bold text-slate-900">Logo &amp; Favicon</h2>
                <p class="text-xs text-slate-500">Logo tampil di aplikasi, email &amp; dokumen. Favicon tampil di tab browser &amp; ikon PWA (disarankan PNG persegi 512×512).</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-6">
            @php $currentLogo = $settings['logo_path'] ?? null; @endphp
            <div class="flex h-24 w-24 flex-none items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-surface-2">
                @if ($currentLogo)
                    <img src="{{ asset('storage/' . $currentLogo) }}" alt="Logo saat ini" class="h-full w-full object-contain p-2">
                @else
                    <span class="font-display text-2xl font-extrabold text-slate-600">DB</span>
                @endif
            </div>
            <div class="flex-1 space-y-3">
                <div class="relative inline-block">
                    <input type="file" name="logo" id="logo-input" accept=".png,.jpg,.jpeg,.svg,.webp,image/*"
                           class="peer absolute inset-0 h-full w-full cursor-pointer opacity-0">
                    <label for="logo-input" class="btn-ghost inline-flex cursor-pointer">📁 Pilih File Logo…</label>
                </div>
                <p id="logo-filename" class="text-xs text-slate-600">Belum ada file dipilih</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-6 border-t border-slate-200 pt-5">
            @php $currentFavicon = $settings['favicon_path'] ?? null; @endphp
            <div class="flex h-16 w-16 flex-none items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-surface-2">
                @if ($currentFavicon)
                    <img src="{{ asset('storage/' . $currentFavicon) }}" alt="Favicon saat ini" class="h-full w-full object-contain p-1.5">
                @else
                    <img src="{{ asset('icons/icon-192.png') }}" alt="Favicon default" class="h-full w-full object-contain p-1.5">
                @endif
            </div>
            <div class="flex-1 space-y-3">
                <div class="relative inline-block">
                    <input type="file" name="favicon" id="favicon-input" accept=".png,.jpg,.jpeg,.svg,.webp,.ico,image/*"
                           class="peer absolute inset-0 h-full w-full cursor-pointer opacity-0">
                    <label for="favicon-input" class="btn-ghost inline-flex cursor-pointer">🖼️ Pilih File Favicon…</label>
                </div>
                <p id="favicon-filename" class="text-xs text-slate-600">Belum ada file dipilih</p>
            </div>
        </div>

        <div class="flex justify-end"><button type="submit" class="btn-primary">Simpan Logo / Favicon</button></div>
    </form>

    {{-- ===== TANDA TANGAN DIGITAL ===== --}}
    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="card space-y-5 p-6 animate-fade-up" style="animation-delay: 0.21s">
        @csrf
        <input type="hidden" name="section" value="signature">

        <div class="flex items-center gap-3">
            <div class="rounded-xl bg-amber-500/15 p-2.5 text-amber-600 ring-1 ring-amber-500/25">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487 18.549 3.8a1.875 1.875 0 0 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/></svg>
            </div>
            <div>
                <h2 class="font-display text-sm font-bold text-slate-900">Tanda Tangan Digital</h2>
                <p class="text-xs text-slate-500">Tampil otomatis di bagian tanda tangan saat laporan dicetak / disimpan PDF.</p>
            </div>
        </div>

        @error('signature')
            <div class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-600">{{ $message }}</div>
        @enderror

        <div class="flex flex-wrap items-center gap-6">
            @php $currentSignature = $settings['signature_path'] ?? null; @endphp
            <div class="flex h-24 w-44 flex-none items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-surface-2">
                @if ($currentSignature)
                    <img src="{{ asset('storage/' . $currentSignature) }}" alt="Tanda tangan saat ini" class="h-full w-full object-contain p-2">
                @else
                    <span class="text-xs italic text-slate-400">Belum ada tanda tangan</span>
                @endif
            </div>
            <div class="flex-1 space-y-3">
                <div class="relative inline-block">
                    <input type="file" name="signature" id="signature-input" accept=".png,.jpg,.jpeg,.webp,image/*"
                           class="peer absolute inset-0 h-full w-full cursor-pointer opacity-0">
                    <label for="signature-input" class="btn-ghost inline-flex cursor-pointer">✍️ Pilih Gambar Tanda Tangan…</label>
                </div>
                <p id="signature-filename" class="text-xs text-slate-600">Disarankan PNG transparan, maks 1MB</p>
                @if ($currentSignature)
                    <label class="flex items-center gap-2 text-xs font-medium text-rose-500">
                        <input type="checkbox" name="signature_remove" value="1" class="rounded border-slate-300 text-rose-500 focus:ring-rose-400">
                        Hapus tanda tangan saat disimpan
                    </label>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="signature_name">Nama Penandatangan</label>
                <input class="input" type="text" id="signature_name" name="signature_name" placeholder="{{ $settings['director_name'] ?? 'Hendro Permana' }}" value="{{ old('signature_name', $settings['signature_name'] ?? '') }}">
            </div>
            <div>
                <label class="label" for="signature_title">Jabatan</label>
                <input class="input" type="text" id="signature_title" name="signature_title" placeholder="Direktur" value="{{ old('signature_title', $settings['signature_title'] ?? '') }}">
            </div>
        </div>

        <div class="flex justify-end"><button type="submit" class="btn-primary">Simpan Tanda Tangan</button></div>
    </form>

    {{-- ===== SMTP ===== --}}
    <form method="POST" action="{{ route('settings.update') }}" class="card space-y-5 p-6 animate-fade-up" style="animation-delay: 0.24s">
        @csrf
        <input type="hidden" name="section" value="smtp">

        <div class="flex items-center gap-3">
            <div class="rounded-xl bg-violet-500/15 p-2.5 text-violet-600 ring-1 ring-violet-500/25">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>
            </div>
            <div>
                <h2 class="font-display text-sm font-bold text-slate-900">Konfigurasi SMTP</h2>
                <p class="text-xs text-slate-500">Digunakan untuk mengirim kode OTP login &amp; email lainnya.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="smtp_host">SMTP Host *</label>
                <input class="input" type="text" id="smtp_host" name="smtp_host" placeholder="smtp.gmail.com" value="{{ old('smtp_host', $settings['smtp_host'] ?? '') }}" required>
            </div>
            <div>
                <label class="label" for="smtp_port">Port *</label>
                <input class="input" type="number" id="smtp_port" name="smtp_port" placeholder="587" value="{{ old('smtp_port', $settings['smtp_port'] ?? 587) }}" required>
            </div>
            <div>
                <label class="label" for="smtp_username">Username *</label>
                <input class="input" type="text" id="smtp_username" name="smtp_username" placeholder="user@perusahaan.com" value="{{ old('smtp_username', $settings['smtp_username'] ?? '') }}" required>
            </div>
            <div>
                <label class="label" for="smtp_password">Password</label>
                <input class="input" type="password" id="smtp_password" name="smtp_password" placeholder="{{ isset($settings['smtp_password']) ? '•••••••• (tersimpan)' : 'App password / SMTP password' }}">
            </div>
            <div>
                <label class="label" for="smtp_encryption">Enkripsi *</label>
                <select class="input" id="smtp_encryption" name="smtp_encryption">
                    @foreach (['tls' => 'TLS (587)', 'ssl' => 'SSL (465)', 'none' => 'Tanpa Enkripsi'] as $val => $label)
                        <option value="{{ $val }}" {{ old('smtp_encryption', $settings['smtp_encryption'] ?? 'tls') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="smtp_from_address">Alamat Pengirim *</label>
                <input class="input" type="email" id="smtp_from_address" name="smtp_from_address" placeholder="noreply@perusahaan.com" value="{{ old('smtp_from_address', $settings['smtp_from_address'] ?? '') }}" required>
            </div>
        </div>

        <div class="flex justify-end"><button type="submit" class="btn-primary">Simpan SMTP</button></div>
    </form>

    {{-- ===== TEST EMAIL ===== --}}
    <form method="POST" action="{{ route('settings.test-email') }}" class="card space-y-5 p-6 animate-fade-up" style="animation-delay: 0.27s">
        @csrf
        <div class="flex items-center gap-3">
            <div class="rounded-xl bg-emerald-500/15 p-2.5 text-emerald-600 ring-1 ring-emerald-500/25">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5"/></svg>
            </div>
            <div>
                <h2 class="font-display text-sm font-bold text-slate-900">Kirim Email Tes</h2>
                <p class="text-xs text-slate-500">Pastikan konfigurasi SMTP berfungsi sebelum digunakan OTP.</p>
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <input class="input max-w-sm" type="email" name="test_email" placeholder="tujuan@email.com" required>
            <button type="submit" class="btn-primary">Kirim Email Tes</button>
        </div>
    </form>
</div>

<script>
    const fileLabel = (inputId, labelId) => {
        document.getElementById(inputId)?.addEventListener('change', (e) => {
            const name = e.target.files[0]?.name;
            const el = document.getElementById(labelId);
            if (name && el) {
                el.textContent = '📎 ' + name;
                el.classList.remove('text-slate-600');
                el.classList.add('text-brand-600');
            }
        });
    };
    fileLabel('logo-input', 'logo-filename');
    fileLabel('favicon-input', 'favicon-filename');
    fileLabel('signature-input', 'signature-filename');
</script>
@endsection
