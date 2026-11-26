@extends('layouts.app')
@section('title', 'Laporan Prospek')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4 animate-fade-up">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-brand-600">Laporan</p>
            <h1 class="mt-1 font-display text-2xl font-extrabold text-slate-900">Prospek</h1>
            <p class="mt-1 text-sm text-slate-500">Analisa pipeline leads periode {{ $periodLabel }}.</p>
        </div>
        @include('reports.partials.filter', ['reportTitle' => 'Prospek'])
    </div>

    @include('reports.partials.print-header', ['reportTitle' => 'Prospek'])

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.05s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Prospek</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-slate-900">{{ $total }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.1s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Menang (Won)</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-emerald-600">{{ $won }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.15s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Rasio Konversi</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-brand-700">{{ number_format($conversion, 1, ',', '.') }}%</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.2s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Nilai Pipeline</p>
            <p class="mt-2 font-display text-xl font-extrabold text-slate-900">Rp {{ number_format($pipelineValue, 0, ',', '.') }}</p>
            <p class="text-[11px] text-slate-400">prospek yang masih berjalan</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Pipeline per status --}}
        <div class="card animate-fade-up xl:col-span-2" style="animation-delay: 0.1s">
            <div class="border-b border-slate-200 p-5">
                <h2 class="font-display text-sm font-bold text-slate-900">Pipeline per Status</h2>
            </div>
            <div class="space-y-4 p-5">
                @php
                    $statusMeta = [
                        'new' => ['Baru', 'bg-slate-400'],
                        'contacted' => ['Dihubungi', 'bg-sky-500'],
                        'qualified' => ['Qualified', 'bg-violet-500'],
                        'proposal' => ['Penawaran', 'bg-amber-500'],
                        'won' => ['Menang', 'bg-emerald-500'],
                        'lost' => ['Kalah', 'bg-rose-400'],
                    ];
                @endphp
                @foreach ($statusMeta as $st => [$label, $color])
                    @php $row = $byStatus[$st]; $pct = $total > 0 ? ($row['count'] / $total) * 100 : 0; @endphp
                    <div>
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="font-medium text-slate-600">{{ $label }}</span>
                            <span class="text-xs text-slate-400">{{ $row['count'] }} prospek · Rp {{ number_format($row['value'], 0, ',', '.') }}</span>
                        </div>
                        <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $color }} transition-all duration-700" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Per sumber & per sales --}}
        <div class="space-y-6">
            <div class="card p-5 animate-fade-up" style="animation-delay: 0.15s">
                <h2 class="font-display text-sm font-bold text-slate-900">Sumber Prospek</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($bySource as $row)
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="truncate font-medium text-slate-600">{{ $row['source'] }}</span>
                            <span class="flex-none text-xs text-slate-400">{{ $row['count'] }}x</span>
                            <span class="flex-none font-semibold text-slate-800">Rp {{ number_format($row['value'], 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada data.</p>
                    @endforelse
                </div>
            </div>

            <div class="card p-5 animate-fade-up" style="animation-delay: 0.2s">
                <h2 class="font-display text-sm font-bold text-slate-900">Kinerja Sales</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($byAssignee as $row)
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="truncate font-medium text-slate-600">{{ $row['name'] }}</span>
                            <span class="flex-none text-xs text-emerald-600">{{ $row['won'] }}/{{ $row['count'] }} won</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada data.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Daftar prospek --}}
    <div class="card animate-fade-up" style="animation-delay: 0.15s">
        <div class="border-b border-slate-200 p-5">
            <h2 class="font-display text-sm font-bold text-slate-900">Daftar Prospek — {{ $periodLabel }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr><th>Nama</th><th>Perusahaan</th><th>Sumber</th><th>Status</th><th>PIC</th><th class="!text-right">Estimasi Nilai</th></tr>
                </thead>
                <tbody>
                    @forelse ($leads as $lead)
                        <tr>
                            <td class="font-semibold text-slate-700">{{ $lead->name }}</td>
                            <td>{{ $lead->company ?? '—' }}</td>
                            <td>{{ $lead->source ?? '—' }}</td>
                            <td><span class="badge bg-slate-100 text-slate-600">{{ $statusMeta[$lead->status][0] ?? ucfirst($lead->status) }}</span></td>
                            <td>{{ $lead->assignee?->name ?? '—' }}</td>
                            <td class="text-right font-semibold text-slate-800">Rp {{ number_format($lead->estimated_value, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-14 text-center text-slate-500">Tidak ada prospek pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
