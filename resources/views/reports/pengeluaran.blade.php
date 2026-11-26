@extends('layouts.app')
@section('title', 'Laporan Pengeluaran')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4 animate-fade-up">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-brand-600">Laporan</p>
            <h1 class="mt-1 font-display text-2xl font-extrabold text-slate-900">Pengeluaran</h1>
            <p class="mt-1 text-sm text-slate-500">Rekapitulasi biaya operasional periode {{ $periodLabel }}.</p>
        </div>
        @include('reports.partials.filter', ['reportTitle' => 'Pengeluaran'])
    </div>

    @include('reports.partials.print-header', ['reportTitle' => 'Pengeluaran'])

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.05s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Pengeluaran</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-rose-600">Rp {{ number_format($total, 0, ',', '.') }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.1s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Rata-rata / Transaksi</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-slate-900">Rp {{ number_format($avg, 0, ',', '.') }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.15s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Kategori Terbesar</p>
            <p class="mt-2 truncate font-display text-lg font-extrabold text-slate-900">{{ $biggest['category'] ?? '—' }}</p>
            @if ($biggest)
                <p class="text-xs text-slate-400">Rp {{ number_format($biggest['total'], 0, ',', '.') }} ({{ round(($biggest['total'] / max($total, 1)) * 100) }}%)</p>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="card animate-fade-up xl:col-span-2" style="animation-delay: 0.1s">
            <div class="border-b border-slate-200 p-5">
                <h2 class="font-display text-sm font-bold text-slate-900">Rincian Pengeluaran — {{ $periodLabel }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr><th>Tanggal</th><th>Kategori</th><th>Deskripsi</th><th>Klien</th><th class="!text-right">Jumlah</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($expenses as $e)
                            <tr>
                                <td>{{ $e->expense_date->translatedFormat('d M Y') }}</td>
                                <td><span class="badge bg-slate-100 text-slate-600">{{ $e->category }}</span></td>
                                <td class="text-slate-400">{{ $e->description ?? '—' }}</td>
                                <td>{{ $e->client?->company ?? '—' }}</td>
                                <td class="font-semibold text-rose-600">Rp {{ number_format($e->amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-14 text-center text-slate-500">Tidak ada pengeluaran pada periode ini.</td></tr>
                        @endforelse
                        @if ($expenses->isNotEmpty())
                            <tr class="bg-slate-50/70">
                                <td colspan="4" class="font-bold text-slate-700">TOTAL</td>
                                <td class="font-extrabold text-rose-600">Rp {{ number_format($total, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card p-5 animate-fade-up" style="animation-delay: 0.15s">
            <h2 class="font-display text-sm font-bold text-slate-900">Per Kategori</h2>
            <div class="mt-4 space-y-4">
                @forelse ($byCategory as $row)
                    <div>
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="font-medium text-slate-600">{{ $row['category'] }}</span>
                            <span class="font-semibold text-slate-800">Rp {{ number_format($row['total'], 0, ',', '.') }}</span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-gradient-to-r from-rose-400 to-rose-600" style="width: {{ round(($row['total'] / max($total, 1)) * 100) }}%"></div>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-400">{{ $row['count'] }} transaksi · {{ round(($row['total'] / max($total, 1)) * 100, 1) }}%</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">Belum ada data.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
