@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="space-y-7">

    {{-- Header --}}
    <div class="animate-fade-up">
        <h1 class="font-display text-2xl font-extrabold text-slate-900 sm:text-3xl">
            Halo, {{ explode(' ', auth()->user()->name)[0] }} 👋
        </h1>
        <p class="mt-1 text-sm text-slate-500">Berikut ringkasan performa bisnis Anda tahun ini.</p>
    </div>

    {{-- ===== STAT CARDS (count-up animation) ===== --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="stat-card stat-glow-brand animate-fade-up" style="animation-delay: 0.05s">
            <div class="relative z-10">
                <div class="mb-3 inline-flex rounded-xl bg-brand-500/15 p-2.5 text-brand-600 ring-1 ring-brand-500/25">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                </div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Klien</p>
                <p class="mt-1 font-display text-3xl font-extrabold text-slate-900" data-countup="{{ $stats['clients'] }}">0</p>
                <p class="mt-1 text-xs text-slate-600">{{ $stats['leads_won'] }} leads converted</p>
            </div>
        </div>

        <div class="stat-card stat-glow-cyan animate-fade-up" style="animation-delay: 0.12s">
            <div class="relative z-10">
                <div class="mb-3 inline-flex rounded-xl bg-cyan-500/15 p-2.5 text-cyan-300 ring-1 ring-cyan-500/25">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                </div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Leads</p>
                <p class="mt-1 font-display text-3xl font-extrabold text-slate-900" data-countup="{{ $stats['leads'] }}">0</p>
                <p class="mt-1 text-xs text-slate-600">pipeline prospek aktif</p>
            </div>
        </div>

        <div class="stat-card stat-glow-emerald animate-fade-up" style="animation-delay: 0.19s">
            <div class="relative z-10">
                <div class="mb-3 inline-flex rounded-xl bg-emerald-500/15 p-2.5 text-emerald-600 ring-1 ring-emerald-500/25">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                </div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pendapatan (Paid)</p>
                <p class="mt-1 font-display text-3xl font-extrabold text-slate-900" data-countup="{{ $stats['revenue'] }}" data-prefix="Rp " data-decimals="0">Rp 0</p>
                <p class="mt-1 text-xs text-slate-600">{{ $stats['invoices'] }} invoice diterbitkan</p>
            </div>
        </div>

        <div class="stat-card stat-glow-amber animate-fade-up" style="animation-delay: 0.26s">
            <div class="relative z-10">
                <div class="mb-3 inline-flex rounded-xl bg-amber-500/15 p-2.5 text-amber-600 ring-1 ring-amber-500/25">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                </div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tagihan Outstanding</p>
                <p class="mt-1 font-display text-3xl font-extrabold text-slate-900" data-countup="{{ $stats['outstanding'] }}" data-prefix="Rp ">Rp 0</p>
                <p class="mt-1 text-xs text-slate-600">belum dibayar / sebagian</p>
            </div>
        </div>
    </div>

    {{-- ===== CHART + VENN ===== --}}
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-5">

        {{-- Bar chart --}}
        <div class="card p-6 xl:col-span-3 animate-fade-up" style="animation-delay: 0.3s">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h2 class="font-display text-base font-bold text-slate-900">Pendapatan vs Pengeluaran</h2>
                    <p class="text-xs text-slate-500">Periode: Januari – Desember {{ now()->year }}</p>
                </div>
                <span class="badge bg-brand-500/15 text-brand-600 ring-1 ring-brand-500/25">{{ now()->year }}</span>
            </div>

            <div class="relative h-[340px]">
                {{-- Chart loading overlay (spinner) --}}
                <div class="chart-loading" id="chart-loading">
                    <div class="flex flex-col items-center gap-3">
                        <div class="spinner-dual"></div>
                        <span class="text-xs font-medium text-slate-500">Merender grafik…</span>
                    </div>
                </div>
                <canvas id="revenue-chart"
                        data-chart='@json(["labels" => $months->pluck("label"), "revenue" => $months->pluck("revenue"), "expense" => $months->pluck("expense")])'></canvas>
            </div>
        </div>

        {{-- Venn diagram --}}
        <div class="card p-6 xl:col-span-2 animate-fade-up" style="animation-delay: 0.37s">
            <div class="mb-4">
                <h2 class="font-display text-base font-bold text-slate-900">Corong Konversi</h2>
                <p class="text-xs text-slate-500">Leads → Klien → Invoice Lunas</p>
            </div>

            <div class="relative flex items-center justify-center py-2">
                <svg id="venn-diagram" viewBox="0 0 360 300" class="w-full max-w-[340px]">
                    {{-- Leads circle (left) --}}
                    <circle class="venn-circle" cx="145" cy="150" r="95" fill="rgba(91,112,246,0.16)" stroke="rgba(70,78,235,0.75)" stroke-width="2"/>
                    {{-- Clients circle (right) --}}
                    <circle class="venn-circle" cx="215" cy="150" r="95" fill="rgba(8,145,178,0.13)" stroke="rgba(8,145,178,0.7)" stroke-width="2" style="transition-delay: 0.25s"/>
                    {{-- Paid circle (bottom) --}}
                    <circle class="venn-circle" cx="180" cy="195" r="72" fill="rgba(5,150,105,0.14)" stroke="rgba(5,150,105,0.7)" stroke-width="2" style="transition-delay: 0.5s"/>

                    {{-- Core intersection --}}
                    <circle class="venn-core" cx="180" cy="167" r="20" fill="rgba(71,78,235,0.10)" stroke="rgba(71,78,235,0.45)" stroke-width="1.5"/>

                    {{-- Labels --}}
                    <text class="venn-label font-display" x="118" y="90" text-anchor="middle" fill="#4f46e5" font-size="13" font-weight="700">Leads</text>
                    <text class="venn-label font-display" x="118" y="112" text-anchor="middle" fill="#0f172a" font-size="24" font-weight="800">{{ $venn['leads'] }}</text>

                    <text class="venn-label font-display" x="244" y="90" text-anchor="middle" fill="#0891b2" font-size="13" font-weight="700">Klien</text>
                    <text class="venn-label font-display" x="244" y="112" text-anchor="middle" fill="#0f172a" font-size="24" font-weight="800">{{ $venn['clients'] }}</text>

                    <text class="venn-label font-display" x="180" y="278" text-anchor="middle" fill="#059669" font-size="13" font-weight="700">Invoice Lunas</text>
                    <text class="venn-label font-display" x="180" y="256" text-anchor="middle" fill="#0f172a" font-size="20" font-weight="800" style="transition-delay: 0.85s">{{ $venn['paid'] }}</text>

                    <text class="venn-label" x="180" y="172" text-anchor="middle" fill="#0f172a" font-size="11" font-weight="700">{{ $venn['leads_clients'] }} konversi</text>
                </svg>
            </div>

            {{-- Lead status distribution --}}
            <div class="mt-3 space-y-2 border-t border-slate-200 pt-4">
                @php
                    $statusMeta = [
                        'new' => ['Baru', 'bg-sky-400'], 'contacted' => ['Dihubungi', 'bg-indigo-400'],
                        'qualified' => ['Qualified', 'bg-violet-400'], 'proposal' => ['Proposal', 'bg-amber-400'],
                        'won' => ['Menang', 'bg-emerald-400'], 'lost' => ['Kalah', 'bg-rose-400'],
                    ];
                    $totalLeads = max(1, $stats['leads']);
                @endphp
                @foreach ($statusMeta as $status => [$label, $color])
                    <div class="flex items-center gap-3">
                        <span class="w-20 text-[11px] font-medium text-slate-500">{{ $label }}</span>
                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $color }} transition-all duration-1000 ease-out"
                                 style="width: {{ ($leadStatusDist[$status] ?? 0) / $totalLeads * 100 }}%; transition-delay: {{ $loop->index * 0.1 }}s"></div>
                        </div>
                        <span class="w-6 text-right text-[11px] font-bold text-slate-400">{{ $leadStatusDist[$status] ?? 0 }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ===== Recent invoices ===== --}}
    <div class="card animate-fade-up" style="animation-delay: 0.44s">
        <div class="flex items-center justify-between p-6 pb-4">
            <h2 class="font-display text-base font-bold text-slate-900">Invoice Terbaru</h2>
            <a href="{{ route('invoices.index') }}" class="text-xs font-semibold text-brand-400 transition hover:text-brand-600">Lihat semua →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Nomor</th><th>Klien</th><th>Tanggal</th><th>Jatuh Tempo</th><th>Total</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentInvoices as $invoice)
                        @php $badge = match($invoice->status) {
                            'paid' => 'bg-emerald-500/15 text-emerald-600',
                            'partial' => 'bg-amber-500/15 text-amber-600',
                            'sent' => 'bg-sky-500/15 text-sky-600',
                            'overdue' => 'bg-rose-500/15 text-rose-600',
                            'cancelled' => 'bg-slate-500/15 text-slate-400',
                            default => 'bg-slate-500/15 text-slate-400',
                        }; @endphp
                        <tr>
                            <td class="font-display font-bold text-slate-900">{{ $invoice->number }}</td>
                            <td>{{ $invoice->client?->company ?? '—' }}</td>
                            <td>{{ $invoice->invoice_date->translatedFormat('d M Y') }}</td>
                            <td>{{ $invoice->due_date->translatedFormat('d M Y') }}</td>
                            <td class="font-semibold text-slate-900">Rp {{ number_format($invoice->total, 0, ',', '.') }}</td>
                            <td><span class="badge {{ $badge }}">{{ strtoupper($invoice->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-600">Belum ada invoice. <a class="text-brand-400" href="{{ route('invoices.create') }}">Buat pertama →</a></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
