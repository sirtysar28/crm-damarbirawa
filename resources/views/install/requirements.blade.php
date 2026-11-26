@extends('install.layout', ['step' => 1, 'title' => 'Syarat Server'])

@section('content')
    <h2 class="font-display text-xl font-extrabold text-slate-900">Langkah 1 — Syarat Server</h2>
    <p class="mb-6 mt-1 text-sm text-slate-500">Installer memeriksa apakah hosting sudah memenuhi kebutuhan aplikasi.</p>

    <div class="card space-y-2 p-5">
        @foreach ($checks as $label => [$pass, $hint])
            <div class="flex items-start gap-3 rounded-xl px-3 py-2 {{ $pass ? '' : 'bg-rose-50' }}">
                <span class="mt-px flex h-5 w-5 flex-none items-center justify-center rounded-full text-[10px] font-bold text-white {{ $pass ? 'bg-emerald-500' : 'bg-rose-500' }}">{{ $pass ? '✓' : '✗' }}</span>
                <div class="min-w-0">
                    <p class="text-[13px] font-semibold {{ $pass ? 'text-slate-700' : 'text-rose-600' }}">{{ $label }}</p>
                    @unless ($pass)
                        <p class="mt-0.5 text-[11px] text-rose-400">→ {{ $hint }}</p>
                    @endunless
                </div>
            </div>
        @endforeach
    </div>

    <div class="flex items-center justify-between gap-3">
            <p class="text-xs text-slate-400">Semua syarat terpenuhi? Lanjut ke konfigurasi database.</p>
            <a href="{{ route('install.database') }}" class="btn-primary" {{ $allPass ? '' : 'style="opacity:.5;pointer-events:none"' }}>
                Lanjut ke Database →
            </a>
        </div>
@endsection
