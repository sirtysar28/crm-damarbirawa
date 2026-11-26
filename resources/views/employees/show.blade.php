@extends('layouts.app')
@section('title', 'Kinerja — ' . $employee->name)

@section('content')
<div class="space-y-6">
    <div class="animate-fade-up">
        <a href="{{ route('employees.index') }}" class="mb-3 inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-slate-600">← Kembali</a>
        <div class="flex flex-wrap items-center gap-4">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500/25 to-cyan-500/25 font-display text-lg font-extrabold text-brand-700">
                {{ strtoupper(substr($employee->name, 0, 2)) }}
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="font-display text-2xl font-extrabold text-slate-900">{{ $employee->name }}</h1>
                    <span class="badge {{ match($employee->status) { 'active' => 'bg-emerald-100 text-emerald-700', 'leave' => 'bg-amber-100 text-amber-700', default => 'bg-slate-100 text-slate-500' } }}">{{ $employee->statusLabel() }}</span>
                </div>
                <p class="mt-0.5 text-sm text-slate-500">
                    {{ $employee->position ?? '—' }}@if ($employee->department) · {{ $employee->department }}@endif
                    @if ($employee->join_date) · sejak {{ $employee->join_date->translatedFormat('d M Y') }}@endif
                </p>
            </div>
            <div class="ml-auto flex gap-2">
                <a href="{{ route('attendances.create') }}" class="btn-ghost">+ Catat Absensi</a>
                <a href="{{ route('employees.edit', $employee) }}" class="btn-primary">Edit Data</a>
            </div>
        </div>
    </div>

    {{-- Filter periode --}}
    <form method="GET" class="flex flex-wrap items-end gap-3 animate-fade-up" data-no-loader style="animation-delay: 0.04s">
        <div>
            <label class="label" for="f-month">Bulan</label>
            <select class="input" id="f-month" name="month">
                @foreach (['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $i => $label)
                    <option value="{{ $i + 1 }}" {{ $month === $i + 1 ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="f-year">Tahun</label>
            <input class="input" type="number" id="f-year" name="year" min="2000" max="2100" value="{{ $year }}">
        </div>
        <button type="submit" class="btn-ghost">Terapkan</button>
    </form>

    {{-- Skor kinerja --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.06s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Skor Kinerja</p>
            <p class="mt-2 font-display text-2xl font-extrabold {{ $score >= 80 ? 'text-emerald-600' : ($score >= 60 ? 'text-amber-600' : 'text-rose-600') }}">{{ number_format($score, 1, ',', '.') }}</p>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full {{ $score >= 80 ? 'bg-emerald-500' : ($score >= 60 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ min(100, $score) }}%"></div>
            </div>
            <p class="mt-1.5 text-[11px] text-slate-400">kehadiran 50% + tugas 50%</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.1s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tingkat Kehadiran</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-brand-700">{{ number_format($employee->attendanceRate($year, $month), 1, ',', '.') }}%</p>
            <p class="text-[11px] text-slate-400">{{ $recap['total'] }} hari tercatat</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.14s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tugas Selesai</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-emerald-600">{{ $taskStats['completed'] }}<span class="text-base text-slate-400">/{{ $taskStats['total'] }}</span></p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.18s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tugas Terlambat</p>
            <p class="mt-2 font-display text-2xl font-extrabold {{ $taskStats['overdue'] > 0 ? 'text-rose-600' : 'text-slate-400' }}">{{ $taskStats['overdue'] }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- Rekap absensi --}}
        <div class="card animate-fade-up" style="animation-delay: 0.1s">
            <div class="border-b border-slate-200 p-5">
                <h2 class="font-display text-sm font-bold text-slate-900">Rekap Absensi</h2>
            </div>
            <div class="grid grid-cols-3 gap-3 p-5 sm:grid-cols-6">
                @foreach ([
                    ['Hadir', $recap['present'], 'text-emerald-600 bg-emerald-500/10'],
                    ['Telat', $recap['late'], 'text-amber-600 bg-amber-500/10'],
                    ['Izin', $recap['permit'], 'text-sky-600 bg-sky-500/10'],
                    ['Sakit', $recap['sick'], 'text-violet-600 bg-violet-500/10'],
                    ['Cuti', $recap['leave'], 'text-cyan-600 bg-cyan-500/10'],
                    ['Alpa', $recap['absent'], 'text-rose-600 bg-rose-500/10'],
                ] as [$label, $val, $cls])
                    <div class="rounded-xl {{ $cls }} px-3 py-2.5 text-center">
                        <p class="font-display text-lg font-extrabold">{{ $val }}</p>
                        <p class="text-[10px] font-bold uppercase tracking-wider opacity-80">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
            <div class="max-h-72 overflow-y-auto border-t border-slate-200">
                <table class="table-modern">
                    <thead><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($attendances as $a)
                            <tr>
                                <td>{{ $a->date->translatedFormat('d M Y') }}</td>
                                <td>{{ $a->check_in ?? '—' }}</td>
                                <td>{{ $a->check_out ?? '—' }}</td>
                                <td><span class="badge {{ \App\Models\Attendance::statusColor($a->status) }}">{{ $a->statusLabel() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-slate-400">Belum ada absensi bulan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Riwayat tugas --}}
        <div class="card animate-fade-up" style="animation-delay: 0.14s">
            <div class="border-b border-slate-200 p-5">
                <h2 class="font-display text-sm font-bold text-slate-900">Riwayat Tugas</h2>
            </div>
            <div class="max-h-[26rem] divide-y divide-slate-100 overflow-y-auto">
                @forelse ($tasks as $task)
                    <a href="{{ route('tasks.show', $task) }}" class="block p-4 transition-colors hover:bg-brand-50/30">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-semibold text-slate-800">{{ $task->title }}</span>
                            <span class="badge {{ \App\Models\Task::statusColor($task->status) }}">{{ $task->statusLabel() }}</span>
                            @if ($task->isOverdue())<span class="badge bg-rose-100 text-rose-700">⚠ Terlambat</span>@endif
                        </div>
                        <div class="mt-1.5 flex items-center gap-3">
                            <div class="h-1.5 max-w-[200px] flex-1 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $task->status === 'completed' ? 'bg-emerald-500' : 'bg-brand-500' }}" style="width: {{ $task->progress }}%"></div>
                            </div>
                            <span class="text-[11px] font-bold text-slate-500">{{ $task->progress }}%</span>
                            @if ($task->due_date)
                                <span class="text-[11px] text-slate-400">📅 {{ $task->due_date->translatedFormat('d M Y') }}</span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="py-14 text-center text-sm text-slate-400">Belum ada tugas untuk karyawan ini.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Info tambahan --}}
    <div class="card grid grid-cols-1 gap-5 p-6 animate-fade-up sm:grid-cols-3" style="animation-delay: 0.18s">
        <div>
            <p class="label">Gaji Pokok</p>
            <p class="text-sm font-semibold text-slate-700">Rp {{ number_format($employee->base_salary, 0, ',', '.') }}</p>
        </div>
        <div>
            <p class="label">Kontak</p>
            <p class="text-sm font-semibold text-slate-700">{{ $employee->phone ?? $employee->email ?? '—' }}</p>
        </div>
        <div>
            <p class="label">Akun Login</p>
            <p class="text-sm font-semibold text-slate-700">{{ $employee->user?->email ?? 'Tidak terhubung' }}</p>
        </div>
        @if ($employee->notes)
            <div class="sm:col-span-3">
                <p class="label">Catatan</p>
                <p class="whitespace-pre-line text-sm text-slate-600">{{ $employee->notes }}</p>
            </div>
        @endif
    </div>
</div>
@endsection
