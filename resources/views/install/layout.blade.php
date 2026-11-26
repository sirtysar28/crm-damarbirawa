<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Installer — @yield('title', 'Mulai')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    {{-- Aset statis tanpa Vite (cPanel-friendly) --}}
    <link rel="stylesheet" href="{{ asset('assets/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
    <script src="{{ asset('assets/app.js') }}" defer></script>
</head>
<body class="min-h-screen">

{{-- ===== GLOBAL SPINNER ===== --}}
<div id="page-loader" aria-hidden="true">
    <div class="spinner-dual"></div>
    <span class="loader-title">Memuat…</span>
    <div class="loader-bar"></div>
</div>

<div class="flex min-h-screen">

    {{-- ===== PANEL KIRI: identitas & langkah ===== --}}
    <aside class="relative hidden w-[440px] flex-none flex-col justify-between overflow-hidden bg-gradient-to-br from-[#0a1030] via-[#070c24] to-[#04061a] p-12 lg:flex">
        <div class="pointer-events-none absolute inset-0 bg-grid opacity-30"></div>
        <div class="pointer-events-none absolute -right-32 -top-32 h-[420px] w-[420px] rounded-full bg-brand-500/10 blur-[150px]"></div>

        <div class="relative z-10">
            <div class="mb-10 flex items-center gap-4 animate-fade-up">
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/10 font-display text-lg font-extrabold text-white ring-1 ring-white/20 backdrop-blur">DB</div>
                <div>
                    <p class="font-display text-xl font-extrabold text-white">DBK CRM <span class="text-brand-300">Installer</span></p>
                    <p class="text-xs font-medium tracking-wide text-slate-400">Setup otomatis — tanpa terminal</p>
                </div>
            </div>

            <h1 class="font-display text-2xl font-extrabold leading-snug text-white animate-fade-up" style="animation-delay: .08s">
                Selamat datang!<br>
                <span class="text-slate-400 font-semibold text-lg">3 langkah menuju CRM siap pakai.</span>
            </h1>

            {{-- indikator langkah --}}
            @php
                $steps = [
                    1 => ['Syarat Server', 'Cek PHP & ekstensi'],
                    2 => ['Database', 'Koneksi MySQL cPanel'],
                    3 => ['Aplikasi & Admin', 'Identitas + akun pertama'],
                    4 => ['Selesai', 'Login & mulai bekerja'],
                ];
                $current = $step ?? 1;
            @endphp
            <ol class="mt-10 space-y-1">
                @foreach ($steps as $num => [$title, $desc])
                    @php
                        $state = $num < $current ? 'done' : ($num === $current ? 'active' : 'todo');
                    @endphp
                    <li class="flex items-center gap-4 rounded-xl px-3 py-2.5 animate-fade-up" style="animation-delay: {{ 0.15 + $num * 0.07 }}s">
                        <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full text-xs font-bold
                            {{ $state === 'done' ? 'bg-emerald-400/20 text-emerald-300 ring-1 ring-emerald-400/40' : ($state === 'active' ? 'bg-brand-500 text-white shadow-lg shadow-brand-500/40' : 'bg-white/5 text-slate-500 ring-1 ring-white/10') }}">
                            {{ $state === 'done' ? '✓' : $num }}
                        </span>
                        <div>
                            <p class="text-sm font-semibold {{ $state === 'todo' ? 'text-slate-500' : 'text-white' }}">{{ $title }}</p>
                            <p class="text-[11px] {{ $state === 'todo' ? 'text-slate-600' : 'text-slate-400' }}">{{ $desc }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        <p class="relative z-10 text-[11px] text-slate-500 animate-fade-up" style="animation-delay: .5s">
            Laravel {{ \Illuminate\Foundation\Application::VERSION }} · PHP {{ PHP_VERSION }} — Developed by
            <a href="https://trijayasolution.com" target="_blank" class="font-semibold text-slate-400 hover:text-brand-300">Trijaya Solution</a>
        </p>
    </aside>

    {{-- ===== PANEL KANAN: konten wizard ===== --}}
    <main class="flex flex-1 items-center justify-center bg-surface-0 px-5 py-10 sm:px-10">
        <div class="w-full max-w-xl">
            {{-- header mobile --}}
            <div class="mb-6 flex items-center gap-3 lg:hidden">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-800 font-display text-xs font-extrabold text-white shadow-lg">DB</div>
                <div>
                    <p class="font-display text-sm font-bold text-slate-900">DBK CRM Installer</p>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-slate-400">Langkah {{ $step ?? 1 }} dari 4</p>
                </div>
            </div>

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-600 animate-fade-in">
                    <ul class="space-y-1">@foreach ($errors->all() as $e)<li>• {{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="animate-fade-up">
                @yield('content')
            </div>
        </div>
    </main>
</div>
@stack('scripts')
</body>
</html>
