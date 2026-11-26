@extends('install.layout', ['step' => 4, 'title' => 'Selesai'])

@section('content')
    <div class="text-center">
        <div class="mx-auto mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-emerald-500/10 ring-1 ring-emerald-500/30 animate-fade-up">
            <svg class="h-10 w-10 text-emerald-500" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
        </div>
        <h2 class="font-display text-2xl font-extrabold text-slate-900 animate-fade-up" style="animation-delay:.06s">Install Berhasil! 🎉</h2>
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500 animate-fade-up" style="animation-delay:.12s">
            <strong class="text-slate-700">{{ $data['app_name'] }}</strong> sudah siap dipakai.
            Database termigrasi, identitas perusahaan terisi, dan installer sudah terkunci.
        </p>
    </div>

    <div class="card mt-6 divide-y divide-slate-100 p-0 animate-fade-up" style="animation-delay:.18s">
        <div class="px-5 py-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-slate-400">Akun Admin Anda</p>
            <p class="mt-1.5 font-mono text-[13px] text-slate-800">{{ $data['admin_email'] }}</p>
            <p class="mt-0.5 text-[11px] text-slate-400">Password: yang Anda isi pada langkah 3 (tidak ditampilkan demi keamanan).</p>
        </div>
        <div class="px-5 py-4">
            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-slate-400">Langkah selanjutnya (opsional)</p>
            <ul class="mt-2 space-y-1 text-[12px] leading-relaxed text-slate-500">
                <li>• Ganti logo &amp; favicon: <strong>Pengaturan → Logo &amp; Favicon</strong></li>
                <li>• Aktifkan OTP email: <strong>Pengaturan → Konfigurasi SMTP</strong> lalu aktifkan OTP</li>
                <li>• Buat akun staff: minta admin lewat menu manajemen user</li>
            </ul>
        </div>
    </div>

    <div class="mt-6 flex justify-center animate-fade-up" style="animation-delay:.24s">
        <a href="{{ route('login') }}" class="btn-primary !px-10 !py-3 text-[15px]">Masuk ke Aplikasi →</a>
    </div>
@endsection
