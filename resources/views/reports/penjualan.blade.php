@extends('layouts.app')
@section('title', 'Laporan Penjualan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4 animate-fade-up">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-brand-600">Laporan</p>
            <h1 class="mt-1 font-display text-2xl font-extrabold text-slate-900">Penjualan</h1>
            <p class="mt-1 text-sm text-slate-500">Rekapitulasi invoice &amp; penjualan periode {{ $periodLabel }}.</p>
        </div>
        @include('reports.partials.filter', ['reportTitle' => 'Penjualan'])
    </div>

    {{-- Kop cetak (hanya tampil saat print) --}}
    @include('reports.partials.print-header', ['reportTitle' => 'Penjualan'])

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.05s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Invoice</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-slate-900">{{ $totals['count'] }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.1s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Nilai Penjualan</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-brand-700">Rp {{ number_format($totals['total'], 0, ',', '.') }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.15s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sudah Dibayar</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-emerald-600">Rp {{ number_format($totals['paid'], 0, ',', '.') }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.2s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Belum Dibayar</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-rose-600">Rp {{ number_format($totals['unpaid'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Tabel invoice --}}
        <div class="card animate-fade-up xl:col-span-2" style="animation-delay: 0.1s">
            <div class="border-b border-slate-200 p-5">
                <h2 class="font-display text-sm font-bold text-slate-900">Daftar Invoice — {{ $periodLabel }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr><th>Nomor</th><th>Klien</th><th>Tanggal</th><th>Status</th><th class="!text-right">Total</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($invoices as $inv)
                            <tr>
                                <td>
                                    <a href="{{ route('invoices.print', $inv) }}" target="_blank" class="font-semibold text-brand-700 hover:underline">{{ $inv->number }}</a>
                                    @if ($inv->doc_number)<span class="block text-[11px] text-slate-400">{{ $inv->doc_number }}</span>@endif
                                </td>
                                <td>{{ $inv->client?->company ?? '—' }}</td>
                                <td>{{ $inv->invoice_date->translatedFormat('d M Y') }}</td>
                                <td><span class="badge bg-slate-100 text-slate-600">{{ ucfirst($inv->status) }}</span></td>
                                <td class="font-semibold text-slate-800">Rp {{ number_format($inv->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-14 text-center text-slate-500">Tidak ada invoice pada periode ini.</td></tr>
                        @endforelse
                        @if ($invoices->isNotEmpty())
                            <tr class="bg-slate-50/70">
                                <td colspan="4" class="font-bold text-slate-700">TOTAL</td>
                                <td class="font-extrabold text-brand-700">Rp {{ number_format($totals['total'], 0, ',', '.') }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Breakdown --}}
        <div class="space-y-6">
            <div class="card p-5 animate-fade-up" style="animation-delay: 0.15s">
                <h2 class="font-display text-sm font-bold text-slate-900">Per Status</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($byStatus as $st => $row)
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="font-medium capitalize text-slate-600">{{ $st }}</span>
                            <span class="text-slate-400">{{ $row['count'] }}x</span>
                            <span class="ml-auto font-semibold text-slate-800">Rp {{ number_format($row['total'], 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada data.</p>
                    @endforelse
                </div>
            </div>

            <div class="card p-5 animate-fade-up" style="animation-delay: 0.2s">
                <h2 class="font-display text-sm font-bold text-slate-900">Top Klien</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($byClient as $row)
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="truncate font-medium text-slate-600">{{ $row['client'] }}</span>
                            <span class="flex-none text-xs text-slate-400">{{ $row['count'] }} inv</span>
                            <span class="flex-none font-semibold text-slate-800">Rp {{ number_format($row['total'], 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada data.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
