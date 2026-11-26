<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $settings['company_name'] ?? config('app.name') }}</title>

    {{-- PWA --}}
    <meta name="theme-color" content="#f4f6fb">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $settings['company_name'] ?? 'DBK CRM' }}">
    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="icon" href="{{ $faviconUrl ?? asset('icons/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl ?? asset('icons/icon-192.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Aset statis tanpa Vite — hasil build disalin ke public/assets (lihat bin/sync-assets.sh).
         cPanel tidak memerlukan Node/npm karena file berikut diupload jadi beserta proyek. --}}
    <link rel="stylesheet" href="{{ asset('assets/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
    {{-- Tambahan modul baru (Laporan/Tugas/Karyawan/Absensi/Kalender + submenu sidebar
         & CSS cetak). File terpisah agar deploy tidak wajib mengganti app.css. --}}
    @php $extraCss = public_path('assets/crm-extra.css') @endphp
    <link rel="stylesheet" href="{{ asset('assets/crm-extra.css') }}?v={{ file_exists($extraCss) ? filemtime($extraCss) : '1' }}">
    <script src="{{ asset('assets/app.js') }}" defer></script>
</head>
<body class="min-h-screen">

{{-- ===== GLOBAL SPINNER LOADER (navigasi antar halaman) ===== --}}
<div id="page-loader" aria-hidden="true">
    <div class="spinner-dual"></div>
    <span class="loader-title">Memuat…</span>
    <div class="loader-bar"></div>
</div>

{{-- ===== Backdrop drawer mobile ===== --}}
<div id="sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-slate-900/50 backdrop-blur-sm lg:hidden"></div>

<div class="flex min-h-screen">

    {{-- ===== SIDEBAR ===== --}}
    <aside id="app-sidebar" class="app-sidebar fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-slate-200 bg-white transition-all duration-300 ease-in-out lg:translate-x-0">

        <div class="sidebar-head flex h-16 flex-none items-center gap-3 border-b border-slate-200 px-4">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="Logo" class="sidebar-logo h-9 w-9 flex-none rounded-xl object-contain">
            @else
                <div class="sidebar-logo flex h-9 w-9 flex-none items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-800 font-display text-sm font-extrabold text-white shadow-lg shadow-brand-200">DB</div>
            @endif
            <div class="sidebar-label min-w-0">
                <p class="truncate font-display text-sm font-bold text-slate-900">{{ $settings['company_name'] ?? 'Damarbirawa' }}</p>
                <p class="truncate text-[10px] font-semibold uppercase tracking-[0.2em] text-slate-400">CRM Suite</p>
            </div>

            {{-- Tombol tutup (mobile) --}}
            <button id="sidebar-close" class="ml-auto rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 lg:hidden" aria-label="Tutup menu">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto overflow-x-hidden p-3">
            @include('partials.sidebar-nav')
        </nav>

        <div class="sidebar-foot flex-none border-t border-slate-200 p-4">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-gradient-to-br from-brand-500/30 to-cyan-500/30 font-display text-xs font-bold text-brand-700">
                    {{ substr(auth()->user()->name, 0, 2) }}
                </div>
                <div class="sidebar-label min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                    <p class="truncate text-[11px] text-slate-400">{{ ucfirst(auth()->user()->role) }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}" data-no-loader>
                    @csrf
                    <button type="submit" class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-500/10 hover:text-rose-500" title="Keluar">
                        <svg class="h-4.5 w-4.5" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                    </button>
                </form>
            </div>

            {{-- Toggle minimize (desktop) --}}
            <button id="sidebar-toggle" class="sidebar-toggle mt-3 hidden w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 py-2 text-xs font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 lg:flex" title="Minimalkan / perbesar menu">
                <svg id="icon-collapse" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m18 15-6-6-6 6"/></svg>
                <span class="sidebar-label">Minimalkan Menu</span>
            </button>
        </div>
    </aside>

    {{-- ===== MAIN ===== --}}
    <div id="app-main" class="app-main flex min-h-screen flex-1 flex-col transition-all duration-300 ease-in-out lg:pl-72">

        {{-- Topbar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-2 border-b border-slate-200 bg-white/80 px-3 backdrop-blur-xl sm:px-6">
            <div class="flex items-center gap-1.5">
                {{-- Hamburger (mobile) --}}
                <button id="sidebar-open" class="rounded-lg p-2.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800 lg:hidden" aria-label="Buka menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>

                {{-- Toggle (desktop) --}}
                <button id="sidebar-toggle-top" class="hidden rounded-lg p-2.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800 lg:block" title="Minimalkan / perbesar menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>

                <p class="hidden font-display text-sm font-semibold text-slate-500 sm:block">
                    {{ now()->translatedFormat('l, d F Y') }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                <div class="hidden items-center gap-2 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-3 py-1.5 md:flex">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                    </span>
                    <span class="text-xs font-semibold text-emerald-600">Sistem Aman &amp; Aktif</span>
                </div>
            </div>
        </header>

        {{-- Flash messages --}}
        @if (session('success'))
            <div class="mx-4 mt-4 animate-fade-up rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 sm:mx-6 sm:mt-6">
                {{ session('success') }}
            </div>
        @endif

        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            {{ $slot ?? $slotDefault ?? '' }}
            @yield('content')
        </main>

        <footer class="border-t border-slate-200 px-6 py-4">
            <p class="flex flex-col items-center gap-1 text-center text-xs text-slate-400 sm:flex-row sm:justify-center sm:gap-2">
                <span>&copy; {{ date('Y') }} {{ $settings['company_name'] ?? 'Damarbirawa CRM' }} — Laravel {{ Illuminate\Foundation\Application::VERSION }} · PHP {{ PHP_VERSION }}</span>
                <span class="hidden sm:inline">·</span>
                <span>Developed by
                    <a href="https://trijayasolution.com" target="_blank" rel="noopener noreferrer"
                       class="font-semibold text-brand-600 transition hover:text-brand-700 hover:underline">Trijaya Solution</a>
                </span>
            </p>
        </footer>
    </div>
</div>

<script>
(() => {
    const sidebar = document.getElementById('app-sidebar');
    const main = document.getElementById('app-main');
    const backdrop = document.getElementById('sidebar-backdrop');
    const toggleBtns = ['sidebar-toggle', 'sidebar-toggle-top'].map((id) => document.getElementById(id)).filter(Boolean);
    const KEY = 'dbk-sidebar-collapsed';

    // --- Desktop: minimize (icon-only) dengan persistensi ---
    const applyCollapsed = (collapsed) => {
        document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
        try { localStorage.setItem(KEY, collapsed ? '1' : '0'); } catch {}
    };

    toggleBtns.forEach((btn) => btn.addEventListener('click', () => {
        applyCollapsed(!document.documentElement.classList.contains('sidebar-collapsed'));
    }));

    try { applyCollapsed(localStorage.getItem(KEY) === '1'); } catch {}

    // --- Mobile: drawer + backdrop ---
    const openDrawer = () => {
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    };
    const closeDrawer = () => {
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
        document.body.style.overflow = '';
    };

    document.getElementById('sidebar-open')?.addEventListener('click', openDrawer);
    document.getElementById('sidebar-close')?.addEventListener('click', closeDrawer);
    backdrop?.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeDrawer(); });

    // Tutup drawer otomatis saat resize ke desktop
    window.addEventListener('resize', () => { if (window.innerWidth >= 1024) closeDrawer(); });

    // --- PWA: register service worker ---
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {});
        });
    }
})();
</script>

{{-- Skrip halaman via @push('scripts') — WAJIB ada agar Terminal & halaman install berfungsi --}}
@stack('scripts')
</body>
</html>
