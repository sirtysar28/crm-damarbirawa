@extends('layouts.app')

@section('title', 'Terminal')
@section('header-title', 'Terminal')
@section('header-sub', 'Jalankan composer & migrasi database langsung dari sini — untuk hosting tanpa akses SSH')

@section('content')
<div class="grid gap-6 xl:grid-cols-3">

    {{-- ================= PANEL KONSOL ================= --}}
    <div class="xl:col-span-2 flex flex-col overflow-hidden rounded-2xl border border-slate-800 bg-[#0b0d24] shadow-xl">

        {{-- title bar konsol --}}
        <div class="flex items-center gap-2 border-b border-white/10 bg-[#141838] px-4 py-3">
            <span class="h-3 w-3 rounded-full bg-rose-500/90"></span>
            <span class="h-3 w-3 rounded-full bg-amber-400/90"></span>
            <span class="h-3 w-3 rounded-full bg-emerald-400/90"></span>
            <p class="ml-2 font-mono text-xs font-semibold text-slate-400">dbk-crm — admin@{{ request()->getHost() }}</p>
            <button type="button" id="term-clear" class="ml-auto rounded-lg px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-500 transition hover:bg-white/5 hover:text-slate-300">Bersihkan</button>
        </div>

        {{-- output --}}
        <div id="term-output" class="min-h-[280px] max-h-[60vh] flex-1 overflow-y-auto p-5 font-mono text-[12.5px] leading-relaxed">
            <p class="text-slate-500">DBK CRM Terminal v1.0 — ketik perintah lewat tombol di bawah.</p>
            <p class="text-slate-600">Hanya admin yang dapat mengakses halaman ini. Semua aktivitas tercatat di log.</p>
        </div>

        {{-- status bar --}}
        <div class="flex items-center gap-2 border-t border-white/10 bg-[#141838] px-4 py-2">
            <span id="term-status-dot" class="h-2 w-2 rounded-full bg-emerald-400"></span>
            <p id="term-status" class="font-mono text-[11px] text-slate-500">Siap.</p>
        </div>
    </div>

    {{-- ================= INFO SERVER ================= --}}
    <div class="space-y-6">

        {{-- composer status --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="flex items-center gap-2 font-display text-sm font-bold text-slate-900">
                <svg class="h-4 w-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5"/></svg>
                Status Composer &amp; Shell
            </h3>
            <ul class="mt-3 space-y-2 text-xs">
                <li class="flex items-start gap-2">
                    <span class="mt-0.5 {{ $shellAvailable ? 'text-emerald-500' : 'text-rose-500' }}">{{ $shellAvailable ? '✓' : '✗' }}</span>
                    <span class="text-slate-600"><strong class="text-slate-800">proc_open/shell:</strong> {{ $shellAvailable ? 'tersedia — composer bisa dijalankan' : 'nonaktif — pakai PHP Composer cPanel / upload folder vendor' }}</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-0.5 {{ $composerBin ? 'text-emerald-500' : 'text-amber-500' }}">{{ $composerBin ? '✓' : '!' }}</span>
                    <span class="text-slate-600"><strong class="text-slate-800">composer binary:</strong> {{ $composerBin ? 'ditemukan' : 'belum ditemukan — upload composer.phar ke root proyek (sejajar file artisan)' }}</span>
                </li>
            </ul>
        </div>

        {{-- cek syarat server --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="flex items-center gap-2 font-display text-sm font-bold text-slate-900">
                <svg class="h-4 w-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                Cek Syarat Server
            </h3>
            <div class="mt-3 max-h-64 space-y-1.5 overflow-y-auto pr-1">
                @foreach ($checks as $label => [$pass, $hint])
                    <div class="flex items-start gap-2.5 rounded-lg px-2 py-1.5 {{ $pass ? '' : 'bg-rose-50' }}">
                        <span class="mt-px flex h-4 w-4 flex-none items-center justify-center rounded-full text-[9px] font-bold text-white {{ $pass ? 'bg-emerald-500' : 'bg-rose-500' }}">{{ $pass ? '✓' : '✗' }}</span>
                        <div>
                            <p class="text-xs font-semibold {{ $pass ? 'text-slate-700' : 'text-rose-600' }}">{{ $label }}</p>
                            @unless ($pass)<p class="text-[10px] text-rose-400">{{ $hint }}</p>@endunless
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- info server --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="flex items-center gap-2 font-display text-sm font-bold text-slate-900">
                <svg class="h-4 w-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 0 1-3-3m3 3a3 3 0 1 0 0 6h13.5a3 3 0 1 0 0-6m-16.5-3a3 3 0 0 1 3-3h13.5a3 3 0 0 1 3 3m-19.5 0a4.5 4.5 0 0 1 .9-2.7L5.737 5.1a3.375 3.375 0 0 1 2.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 0 1 .9 2.7m0 0a3 3 0 0 1-3 3m0 3h.008v.008h-.008v-.008Zm0-6h.008v.008h-.008v-.008Zm-3 6h.008v.008h-.008v-.008Zm0-6h.008v.008h-.008v-.008Z"/></svg>
                Info Server
            </h3>
            <dl class="mt-3 space-y-1.5">
                @foreach ($serverInfo as $k => $v)
                    <div class="flex items-baseline justify-between gap-3 text-xs">
                        <dt class="font-semibold text-slate-500">{{ $k }}</dt>
                        <dd class="truncate font-mono text-[11px] text-slate-800" title="{{ $v }}">{{ $v }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </div>

    {{-- ================= TOMBOL PERINTAH ================= --}}
    <div class="xl:col-span-3 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @php
            $groups = [
                'database' => ['Database & Migrasi', 'M5.25 14.25h13.5m-13.5 0a3 3 0 0 1-3-3m3 3a3 3 0 1 0 0 6h13.5a3 3 0 1 0 0-6m-16.5-3a3 3 0 0 1 3-3h13.5a3 3 0 0 1 3 3', 'border-emerald-200 bg-emerald-50/60'],
                'composer' => ['Composer', 'M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25', 'border-brand-200 bg-brand-50/60'],
                'cache' => ['Cache & Optimasi', 'M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z', 'border-cyan-200 bg-cyan-50/60'],
                'info' => ['Informasi', 'm11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z', 'border-slate-200 bg-slate-50/60'],
            ];
        @endphp

        @foreach ($groups as $groupKey => [$groupTitle, $iconPath, $cardClass])
            <div class="rounded-2xl border {{ $cardClass }} p-5">
                <h3 class="flex items-center gap-2 font-display text-sm font-bold text-slate-800">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/></svg>
                    {{ $groupTitle }}
                </h3>
                <div class="mt-3 space-y-2">
                    @foreach ($commands as $key => $def)
                        @if ($def['group'] === $groupKey)
                            <button type="button" data-cmd="{{ $key }}"
                                    data-label="{{ $def['label'] }}"
                                    data-destructive="{{ ! empty($def['destructive']) ? '1' : '0' }}"
                                    class="term-btn group w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-left shadow-sm transition hover:-translate-y-px hover:border-brand-300 hover:shadow-md {{ ! empty($def['destructive']) ? 'ring-1 ring-rose-100' : '' }}">
                                <span class="flex items-center justify-between gap-2">
                                    <code class="font-mono text-[11px] font-semibold {{ ! empty($def['destructive']) ? 'text-rose-600' : 'text-slate-800' }}">{{ $def['label'] }}</code>
                                    @if (! empty($def['destructive']))
                                        <span class="flex-none rounded-full bg-rose-100 px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-wide text-rose-600">Hati-hati</span>
                                    @endif
                                </span>
                                <span class="mt-0.5 block text-[10.5px] leading-snug text-slate-500">{{ $def['desc'] }}</span>
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- catatan --}}
<p class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800">
    <strong>Catatan cPanel:</strong> untuk deploy pertama kali — upload seluruh file proyek (kecuali <code>node_modules</code>),
    arahkan document root ke folder <code>public/</code>, salin <code>.env</code>, lalu jalankan
    <em>composer install</em> &amp; <em>migrate</em> dari halaman ini. Jika hosting membatasi <code>proc_open</code>,
    gunakan fitur <em>PHP Composer</em> bawaan cPanel atau upload folder <code>vendor/</code> dari komputer lokal
    (folder ini sudah final hasil <code>composer install</code>, tidak perlu dijalankan ulang).
</p>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const out = document.getElementById('term-output');
        const status = document.getElementById('term-status');
        const dot = document.getElementById('term-status-dot');
        let busy = false;

        const scrollDown = () => out.scrollTo({ top: out.scrollHeight, behavior: 'smooth' });

        const writeLine = (text, color = '#94a3b8') => {
            const p = document.createElement('p');
            p.style.color = color;
            p.style.whiteSpace = 'pre-wrap';
            p.textContent = text;
            out.appendChild(p);
            scrollDown();
        };

        const setStatus = (text, color) => {
            status.textContent = text;
            dot.style.backgroundColor = color;
        };

        document.getElementById('term-clear').addEventListener('click', () => {
            out.innerHTML = '';
            writeLine('— layar dibersihkan —', '#475569');
        });

        document.querySelectorAll('.term-btn').forEach((btn) => {
            btn.addEventListener('click', async () => {
                if (busy) return;

                const destructive = btn.dataset.destructive === '1';
                if (destructive && !confirm(`PERINGATAN!\n\n"${btn.dataset.label}" bersifat destruktif (bisa menghapus/mengubah data).\nLanjutkan?`)) {
                    return;
                }

                busy = true;
                setStatus('menjalankan…', '#fbbf24');
                writeLine(`$ ${btn.dataset.label}`, '#7b95fc');

                try {
                    const res = await fetch('{{ route('terminal.run') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ command: btn.dataset.cmd, confirm: destructive ? 'yes' : null }),
                    });
                    const data = await res.json();

                    writeLine(data.output || '(tanpa output)', data.ok ? '#cbd5e1' : '#fda4af');
                    setStatus(data.ok ? 'Selesai ✓' : 'Gagal ✗', data.ok ? '#34d399' : '#fb7185');
                } catch (e) {
                    writeLine('Koneksi gagal / timeout: ' + e.message, '#fda4af');
                    setStatus('error', '#fb7185');
                } finally {
                    busy = false;
                }
            });
        });
    });
</script>
@endpush
