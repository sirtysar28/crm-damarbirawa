@extends('layouts.app')
@section('title', 'Ringkasan Absensi')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4 animate-fade-up">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-brand-600">Laporan</p>
            <h1 class="mt-1 font-display text-2xl font-extrabold text-slate-900">Ringkasan Absensi</h1>
            <p class="mt-1 text-sm text-slate-500">Rekapitulasi kehadiran karyawan periode {{ $periodLabel }}.</p>
        </div>
        @include('reports.partials.filter', ['reportTitle' => 'Ringkasan Absensi'])
    </div>

    @include('reports.partials.print-header', ['reportTitle' => 'Ringkasan Absensi'])

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.05s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Karyawan</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-slate-900">{{ $totals['employees'] }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.1s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Record</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-slate-900">{{ $totals['records'] }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.15s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Hadir</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-emerald-600">{{ $totals['present'] }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.2s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tingkat Kehadiran</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-brand-700">{{ number_format($totals['rate'], 1, ',', '.') }}%</p>
        </div>
    </div>

    <div class="card animate-fade-up" style="animation-delay: 0.1s">
        <div class="border-b border-slate-200 p-5">
            <h2 class="font-display text-sm font-bold text-slate-900">Rekap per Karyawan — {{ $periodLabel }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Jabatan</th>
                        <th class="!text-center">Hadir</th>
                        <th class="!text-center">Terlambat</th>
                        <th class="!text-center">Izin</th>
                        <th class="!text-center">Sakit</th>
                        <th class="!text-center">Cuti</th>
                        <th class="!text-center">Alpa</th>
                        <th class="!text-center">Kehadiran</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recap as $row)
                        <tr>
                            <td>
                                <span class="font-semibold text-slate-700">{{ $row['employee']->name }}</span>
                                @if ($row['employee']->status !== 'active')
                                    <span class="badge ml-1 bg-amber-100 text-amber-700">{{ $row['employee']->statusLabel() }}</span>
                                @endif
                            </td>
                            <td class="text-slate-500">{{ $row['employee']->position ?? '—' }}</td>
                            <td class="text-center font-semibold text-emerald-600">{{ $row['present'] }}</td>
                            <td class="text-center font-semibold text-amber-600">{{ $row['late'] }}</td>
                            <td class="text-center text-sky-600">{{ $row['permit'] }}</td>
                            <td class="text-center text-violet-600">{{ $row['sick'] }}</td>
                            <td class="text-center text-cyan-600">{{ $row['leave'] }}</td>
                            <td class="text-center font-semibold text-rose-600">{{ $row['absent'] }}</td>
                            <td class="text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <div class="h-1.5 w-16 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full {{ $row['rate'] >= 90 ? 'bg-emerald-500' : ($row['rate'] >= 75 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ min(100, $row['rate']) }}%"></div>
                                    </div>
                                    <span class="text-xs font-bold text-slate-600">{{ number_format($row['rate'], 1, ',', '.') }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-14 text-center text-slate-500">Belum ada data karyawan/absensi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tren harian --}}
    <div class="card p-5 sm:p-6 animate-fade-up" style="animation-delay: 0.15s">
        <h2 class="font-display text-sm font-bold text-slate-900">Tren Kehadiran Harian</h2>
        <div class="mt-4 flex items-end gap-[3px] overflow-x-auto pb-2" style="height: 140px">
            @foreach ($daily as $d)
                <div class="group relative flex min-w-[14px] flex-1 flex-col justify-end gap-[2px]" title="Tanggal {{ $d['day'] }}: {{ $d['present'] }} hadir, {{ $d['absent'] }} tidak hadir">
                    <div class="w-full rounded-t bg-rose-300 transition-all group-hover:bg-rose-400" style="height: {{ $d['absent'] * 12 }}px"></div>
                    <div class="w-full rounded-t bg-emerald-400 transition-all group-hover:bg-emerald-500" style="height: {{ $d['present'] * 12 }}px"></div>
                </div>
            @endforeach
        </div>
        <div class="mt-3 flex items-center gap-5 text-xs text-slate-500">
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-400"></span> Hadir</span>
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-rose-300"></span> Tidak hadir (izin/sakit/cuti/alpa)</span>
            <span class="ml-auto">Sumbu: jumlah karyawan per hari</span>
        </div>
    </div>
</div>
@endsection
