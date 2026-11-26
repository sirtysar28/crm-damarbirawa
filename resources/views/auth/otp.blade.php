@extends('layouts.auth', ['logoUrl' => $logoUrl])
@section('title', 'Verifikasi OTP')

@section('auth-content')
    <div class="mb-6 text-center">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-200 animate-pop">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>
        </div>
        <h2 class="font-display text-xl font-extrabold text-slate-900">Verifikasi Dua Faktor</h2>
        <p class="mt-1.5 text-sm leading-relaxed text-slate-500">
            Kode OTP 6 digit telah dikirim ke
            <span class="font-semibold text-slate-700">{{ $maskedEmail }}</span>
        </p>
    </div>

    @if (session('status'))
        <div class="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-700 animate-fade-in">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-600 animate-fade-in">
            {{ $errors->first() }}
        </div>
        <div class="hidden shake-auto"></div>
    @endif

    <form id="otp-form" method="POST" action="{{ route('otp.verify') }}" data-no-loader>
        @csrf

        <div class="mb-6 flex justify-center gap-2.5" dir="ltr">
            @for ($i = 0; $i < 6; $i++)
                <input type="text" class="otp-box {{ $errors->any() ? 'shake-auto' : '' }}"
                       inputmode="numeric" maxlength="1" autocomplete="one-time-code"
                       {{ $i === 0 ? 'autofocus' : '' }}>
            @endfor
        </div>

        <input type="hidden" name="otp" id="otp-hidden">

        <p class="mb-6 text-center text-sm text-slate-500">
            Kode kedaluwarsa dalam
            <span id="otp-countdown" data-seconds="300" class="font-display font-bold text-brand-300">05:00</span>
        </p>

        <button type="submit" class="btn-primary w-full !py-3 text-[15px]">Verifikasi &amp; Masuk</button>
    </form>

    <form method="POST" action="{{ route('otp.resend') }}" class="mt-4">
        @csrf
        <button type="submit" id="otp-resend" class="btn-ghost w-full !py-2.5 text-xs" disabled>
            <span class="opacity-50">Kirim Ulang OTP</span>
        </button>
    </form>

    <a href="{{ route('login') }}" class="mt-5 block text-center text-xs text-slate-500 transition hover:text-brand-700" data-no-loader>
        ← Kembali ke halaman login
    </a>
@endsection
