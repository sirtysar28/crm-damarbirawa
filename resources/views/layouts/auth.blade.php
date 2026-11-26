<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Masuk') — {{ $settings['company_name'] ?? config('app.name') }}</title>
    {{-- PWA --}}
    <meta name="theme-color" content="#070c24">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ $settings['company_name'] ?? 'DBK CRM' }}">
    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="icon" href="{{ $faviconUrl ?? asset('icons/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl ?? asset('icons/icon-192.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    {{-- Aset statis tanpa Vite (cPanel-friendly) --}}
    <link rel="stylesheet" href="{{ asset('assets/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
    <script src="{{ asset('assets/app.js') }}" defer></script>
</head>
<body class="min-h-screen">

{{-- ===== GLOBAL SPINNER LOADER ===== --}}
<div id="page-loader" aria-hidden="true">
    <div class="spinner-dual"></div>
    <span class="loader-title">Memuat…</span>
    <div class="loader-bar"></div>
</div>

<div class="flex min-h-screen">

    {{-- ================= KIRI: FORM LOGIN (LIGHT) ================= --}}
    <div class="auth-light relative flex w-full flex-col items-center justify-center bg-slate-50 px-5 py-10 sm:px-10 lg:w-[46%] lg:px-14 xl:px-20">

        {{-- logo kecil (utama di mobile, pelengkap di desktop) --}}
        <div class="mb-8 flex w-full max-w-[420px] items-center gap-3">
            @if ($logoUrl ?? null)
                <img src="{{ $logoUrl }}" alt="Logo" class="h-11 w-11 rounded-xl object-contain shadow-md ring-1 ring-slate-200">
            @else
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-800 font-display text-sm font-extrabold text-white shadow-lg shadow-brand-200">DB</div>
            @endif
            <div class="lg:hidden">
                <p class="font-display text-sm font-bold text-slate-900">{{ $settings['company_name'] ?? 'Damarbirawa' }}</p>
                <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-slate-400">CRM Suite</p>
            </div>
            <span class="ml-auto hidden rounded-full bg-brand-50 px-3 py-1 text-[10px] font-bold uppercase tracking-widest text-brand-700 ring-1 ring-brand-200 lg:block">Secure Area</span>
        </div>

        <div class="w-full max-w-[420px] animate-fade-up">
            @yield('auth-content')
        </div>

        <p class="mt-8 text-center text-[11px] leading-relaxed text-slate-400">
            &copy; {{ date('Y') }} {{ $settings['company_name'] ?? 'Damarbirawa CRM' }} — Semua hak dilindungi
        </p>
    </div>

    {{-- ================= KANAN: INFORMASI APLIKASI (GELAP) ================= --}}
    @php
        // Inisial otomatis dari nama perusahaan (pengaturan admin) — fallback logo
        $companyName = trim((string) ($settings['company_name'] ?? 'Damarbirawa'));
        $cleanName = trim((string) preg_replace('/\b(?:PT|CV|UD|PERSERO|TBK)\b\.?/i', '', $companyName));
        $words = array_values(array_filter(explode(' ', $cleanName), fn ($w) => $w !== ''));
        $initials = strtoupper(mb_substr($words[0] ?? 'D', 0, 1) . mb_substr($words[1] ?? ($words[0] ?? 'B'), 0, 1));
    @endphp
    <div class="relative hidden flex-1 items-center overflow-hidden bg-gradient-to-br from-[#0a1030] via-[#070c24] to-[#04061a] lg:flex">

        {{-- dekorasi --}}
        <div class="pointer-events-none absolute inset-0 bg-grid opacity-30"></div>
        <div class="pointer-events-none absolute -right-32 -top-32 h-[420px] w-[420px] animate-float rounded-full bg-brand-500/10 blur-[150px]"></div>
        <div class="pointer-events-none absolute -bottom-40 -left-24 h-[380px] w-[380px] animate-float rounded-full bg-cyan-500/[0.07] blur-[150px]" style="animation-delay: -3.5s"></div>

        <div class="relative z-10 w-full max-w-[560px] px-12 py-16 xl:px-16">

            {{-- brand --}}
            <div class="mb-10 flex items-center gap-4 animate-fade-up">
                @if ($logoUrl ?? null)
                    <img src="{{ $logoUrl }}" alt="Logo" class="h-14 w-14 rounded-2xl object-contain shadow-2xl shadow-black/50 ring-1 ring-white/15">
                @else
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/10 font-display text-lg font-extrabold text-white ring-1 ring-white/20 backdrop-blur">{{ $initials }}</div>
                @endif
                <div>
                    <p class="font-display text-xl font-extrabold text-white">{{ $settings['company_name'] ?? 'Damarbirawa' }} <span class="text-brand-300">CRM</span></p>
                    <p class="text-xs font-medium tracking-wide text-slate-400">{{ $settings['company_tagline'] ?? 'Customer Relationship Management Suite' }}</p>
                </div>
            </div>

            {{-- headline --}}
            <h1 class="font-display text-3xl font-extrabold leading-tight text-white animate-fade-up xl:text-[2.6rem]" style="animation-delay: 0.08s">
                Kelola klien, leads &amp;<br>invoice dalam
                <span class="bg-gradient-to-r from-brand-300 to-cyan-300 bg-clip-text text-transparent">satu platform.</span>
            </h1>
            <p class="mt-4 max-w-md text-[15px] leading-relaxed text-slate-400 animate-fade-up" style="animation-delay: 0.16s">
                Dashboard interaktif dengan grafik animasi, keamanan berlapis, dan alur penagihan otomatis —
                dibangun ulang di atas Laravel &amp; PHP modern yang aman.
            </p>

            {{-- fitur --}}
            <ul class="mt-9 grid grid-cols-2 gap-x-8 gap-y-5">
                @php
                    $features = [
                        ['path' => 'M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0 1 18 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m0 0 .5 1.5m-.5-1.5h-9.5m0 0-.5 1.5', 'title' => 'Dashboard Animasi', 'desc' => 'Statistik, bar chart & venn'],
                        ['path' => 'M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z', 'title' => 'Keamanan Berlapis', 'desc' => 'Captcha + OTP via SMTP'],
                        ['path' => 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z', 'title' => 'Invoice Otomatis', 'desc' => 'Multi-item, pajak & diskon'],
                        ['path' => 'm16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z', 'title' => 'Branding Fleksibel', 'desc' => 'Logo & identitas kustom'],
                    ];
                @endphp
                @foreach ($features as $i => $f)
                    <li class="flex items-start gap-3 animate-fade-up" style="animation-delay: {{ 0.24 + $i * 0.08 }}s">
                        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-xl bg-white/10 text-brand-300 ring-1 ring-white/10">
                            <svg class="h-4.5 w-4.5" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $f['path'] }}"/></svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-white">{{ $f['title'] }}</p>
                            <p class="text-xs text-slate-400">{{ $f['desc'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>

            {{-- statistik --}}
            @php
                try {
                    $infoStats = [
                        'Klien Aktif' => \App\Models\Client::count(),
                        'Total Leads' => \App\Models\Lead::count(),
                        'Invoice Terbit' => \App\Models\Invoice::count(),
                    ];
                } catch (\Throwable) {
                    $infoStats = ['Klien Aktif' => 0, 'Total Leads' => 0, 'Invoice Terbit' => 0];
                }
            @endphp
            <div class="mt-10 flex divide-x divide-white/10 rounded-2xl border border-white/10 bg-white/[0.04] backdrop-blur animate-fade-up" style="animation-delay: 0.6s">
                @foreach ($infoStats as $label => $value)
                    <div class="flex-1 px-6 py-4 text-center">
                        <p class="font-display text-2xl font-extrabold text-white" data-countup="{{ $value }}">0</p>
                        <p class="mt-0.5 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-400">{{ $label }}</p>
                    </div>
                @endforeach
            </div>

            {{-- footer tech --}}
            <p class="mt-8 text-[11px] text-slate-500 animate-fade-up" style="animation-delay: 0.68s">
                Ditenagai <span class="font-semibold text-slate-400">Laravel {{ Illuminate\Foundation\Application::VERSION }}</span>
                &amp; <span class="font-semibold text-slate-400">PHP {{ PHP_VERSION }}</span> — terlindungi dari eksploitasi webshell.
            </p>
        </div>
    </div>
</div>

<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {});
        });
    }
</script>
</body>
</html>
