@extends('layouts.auth', ['logoUrl' => $logoUrl])
@section('title', 'Masuk')

@section('auth-content')
    <h2 class="font-display text-xl font-extrabold text-slate-900">Selamat Datang Kembali 👋</h2>
    <p class="mb-6 mt-1 text-sm text-slate-500">Masuk untuk melanjutkan ke dashboard CRM Anda.</p>

    @if (session('status'))
        <div class="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-700 animate-fade-in">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-600 animate-fade-in">
            <ul class="space-y-1">
                @foreach ($errors->all() as $error)
                    <li>• {{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label class="label" for="email">Email</label>
            <input class="input" type="email" id="email" name="email" value="{{ old('email') }}"
                   placeholder="nama@perusahaan.com" required autofocus autocomplete="username">
        </div>

        <div>
            <label class="label" for="password">Password</label>
            <input class="input" type="password" id="password" name="password"
                   placeholder="••••••••" required autocomplete="current-password">
        </div>

        {{-- ===== CAPTCHA 5 KARAKTER ===== --}}
        <div>
            <label class="label" for="captcha-input">Captcha <span class="text-slate-400">(5 karakter)</span></label>
            <div class="flex items-center gap-3">
                <img id="captcha-image" src="{{ $captchaImage }}" alt="Captcha"
                     class="h-[70px] w-[228px] flex-none rounded-xl border border-slate-200 bg-slate-900 object-cover select-none shadow-sm transition-opacity duration-150"
                     draggable="false" oncontextmenu="return false" title="Kode keamanan">
                <button type="button" id="refresh-captcha" data-url="{{ route('captcha.refresh') }}"
                        class="btn-ghost h-[70px] !px-3.5" title="Ganti captcha">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                </button>
            </div>
            <input class="input mt-2.5 font-display text-lg !tracking-[0.45em] uppercase" type="text"
                   id="captcha-input" name="captcha" maxlength="5" autocomplete="off"
                   placeholder="·····" required style="text-transform: uppercase">
        </div>

        @php $otpOn = ($settings['otp_enabled'] ?? '0') === '1'; @endphp
        <button type="submit" class="btn-primary w-full !py-3 text-[15px]">
            {{ $otpOn ? 'Masuk & Kirim OTP' : 'Masuk' }}
        </button>

        <p class="mt-4 text-center text-[11px] text-slate-400">
            {{ $otpOn
                ? 'Verifikasi 2 langkah (captcha + OTP email) aktif.'
                : 'Dilindungi captcha & rate limiting.' }}
        </p>
    </form>
@endsection
