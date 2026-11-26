@extends('layouts.app')
@section('title', 'Laporan Pengeluaran vs Pendapatan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4 animate-fade-up">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-brand-600">Laporan</p>
            <h1 class="mt-1 font-display text-2xl font-extrabold text-slate-900">Pengeluaran vs Pendapatan</h1>
            <p class="mt-1 text-sm text-slate-500">Perbandingan pendapatan (invoice lunas/sebagian) dan pengeluaran tahun {{ $year }}.</p>
        </div>
        @include('reports.partials.filter', ['reportTitle' => 'Pengeluaran vs Pendapatan', 'hideMonth' => true, 'periodLabel' => 'Tahun ' . $year])
    </div>

    @include('reports.partials.print-header', ['reportTitle' => 'Pengeluaran vs Pendapatan', 'periodLabel' => 'Tahun ' . $year])

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.05s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Pendapatan</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-emerald-600">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.1s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Pengeluaran</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-rose-600">Rp {{ number_format($totalExpense, 0, ',', '.') }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.15s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $profit >= 0 ? 'Laba Bersih' : 'Rugi Bersih' }}</p>
            <p class="mt-2 font-display text-2xl font-extrabold {{ $profit >= 0 ? 'text-brand-700' : 'text-rose-600' }}">Rp {{ number_format(abs($profit), 0, ',', '.') }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.2s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Margin Laba</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-slate-900">{{ number_format($margin, 1, ',', '.') }}%</p>
            <p class="text-[11px] text-slate-400">Bulan terbaik: {{ $bestMonth['label'] ?? '—' }}</p>
        </div>
    </div>

    <div class="card animate-fade-up p-5 sm:p-6" style="animation-delay: 0.1s">
        <h2 class="font-display text-sm font-bold text-slate-900">Grafik Bulanan</h2>
        <div class="relative mt-4" style="height: 320px">
            <canvas id="chart-pendapatan"></canvas>
        </div>
    </div>

    <div class="card animate-fade-up" style="animation-delay: 0.15s">
        <div class="border-b border-slate-200 p-5">
            <h2 class="font-display text-sm font-bold text-slate-900">Tabel Bulanan — Tahun {{ $year }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr><th>Bulan</th><th class="!text-right">Pendapatan</th><th class="!text-right">Pengeluaran</th><th class="!text-right">Selisih</th><th class="!text-right">Margin</th></tr>
                </thead>
                <tbody>
                    @foreach ($months as $m)
                        @php $mProfit = $m['revenue'] - $m['expense']; $mMargin = $m['revenue'] > 0 ? ($mProfit / $m['revenue']) * 100 : 0; @endphp
                        <tr>
                            <td class="font-semibold text-slate-700">{{ $m['label'] }}</td>
                            <td class="text-right text-emerald-600">Rp {{ number_format($m['revenue'], 0, ',', '.') }}</td>
                            <td class="text-right text-rose-600">Rp {{ number_format($m['expense'], 0, ',', '.') }}</td>
                            <td class="text-right font-semibold {{ $mProfit >= 0 ? 'text-slate-800' : 'text-rose-600' }}">{{ $mProfit >= 0 ? '' : '−' }}Rp {{ number_format(abs($mProfit), 0, ',', '.') }}</td>
                            <td class="text-right text-slate-500">{{ number_format($mMargin, 1, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                    <tr class="bg-slate-50/70">
                        <td class="font-bold text-slate-700">TOTAL</td>
                        <td class="text-right font-extrabold text-emerald-600">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</td>
                        <td class="text-right font-extrabold text-rose-600">Rp {{ number_format($totalExpense, 0, ',', '.') }}</td>
                        <td class="text-right font-extrabold {{ $profit >= 0 ? 'text-brand-700' : 'text-rose-600' }}">Rp {{ number_format(abs($profit), 0, ',', '.') }}</td>
                        <td class="text-right font-extrabold text-slate-700">{{ number_format($margin, 1, ',', '.') }}%</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.min.js"></script>
<script>
    window.addEventListener('DOMContentLoaded', () => {
        const el = document.getElementById('chart-pendapatan');
        if (!el || typeof Chart === 'undefined') return;

        const data = @json($months);
        new Chart(el, {
            type: 'bar',
            data: {
                labels: data.map((m) => m.label),
                datasets: [
                    {
                        label: 'Pendapatan',
                        data: data.map((m) => m.revenue),
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderRadius: 7,
                    },
                    {
                        label: 'Pengeluaran',
                        data: data.map((m) => m.expense),
                        backgroundColor: 'rgba(244, 63, 94, 0.85)',
                        borderRadius: 7,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 900, easing: 'easeOutQuart' },
                plugins: {
                    legend: { labels: { usePointStyle: true, boxWidth: 8 } },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${ctx.dataset.label}: Rp ${Number(ctx.parsed.y).toLocaleString('id-ID')}`,
                        },
                    },
                },
                scales: {
                    y: {
                        ticks: { callback: (v) => 'Rp ' + (v >= 1_000_000_000 ? (v / 1_000_000_000) + ' M' : v >= 1_000_000 ? (v / 1_000_000) + ' jt' : v.toLocaleString('id-ID')) },
                        grid: { color: 'rgba(148, 163, 184, 0.15)' },
                    },
                },
            },
        });
    });
</script>
@endpush
@endsection
