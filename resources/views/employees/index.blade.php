@extends('layouts.app')
@section('title', 'Karyawan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 animate-fade-up">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-slate-900">Karyawan</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola data pegawai &amp; pantau kinerja tim.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('attendances.create') }}" class="btn-ghost">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox=" 0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                Catat Absensi
            </a>
            <a href="{{ route('employees.create') }}" class="btn-primary">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                Tambah Karyawan
            </a>
        </div>
    </div>

    {{-- Statistik ringkas --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.04s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-slate-900">{{ $counts['all'] }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.08s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Aktif</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-emerald-600">{{ $counts['active'] }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.12s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Cuti</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-amber-600">{{ $counts['leave'] }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.16s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Resign</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-slate-500">{{ $counts['resigned'] }}</p>
        </div>
    </div>

    <div class="card animate-fade-up" style="animation-delay: 0.08s">
        <form method="GET" class="flex flex-wrap gap-3 border-b border-slate-200 p-4" data-no-loader>
            <input type="text" name="q" value="{{ $q }}" class="input max-w-xs" placeholder="Cari nama / jabatan / divisi…">
            <select name="status" class="input max-w-[10rem]">
                <option value="">Semua status</option>
                @foreach (\App\Models\Employee::STATUS_LABELS as $val => $label)
                    <option value="{{ $val }}" {{ $status === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-ghost">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr><th>Nama</th><th>Jabatan</th><th>Divisi</th><th>Kontak</th><th>Masuk</th><th>Status</th><th class="!text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-gradient-to-br from-brand-500/25 to-cyan-500/25 text-xs font-bold text-brand-700">
                                        {{ strtoupper(substr($employee->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('employees.show', $employee) }}" class="block font-semibold text-slate-800 hover:text-brand-700 hover:underline">{{ $employee->name }}</a>
                                        @if ($employee->user)
                                            <span class="text-[11px] text-slate-400">akun: {{ $employee->user->email }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>{{ $employee->position ?? '—' }}</td>
                            <td>{{ $employee->department ?? '—' }}</td>
                            <td class="text-slate-500">{{ $employee->phone ?? $employee->email ?? '—' }}</td>
                            <td>{{ $employee->join_date?->translatedFormat('M Y') ?? '—' }}</td>
                            <td>
                                <span class="badge {{ match($employee->status) { 'active' => 'bg-emerald-100 text-emerald-700', 'leave' => 'bg-amber-100 text-amber-700', default => 'bg-slate-100 text-slate-500' } }}">{{ $employee->statusLabel() }}</span>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('employees.show', $employee) }}" class="rounded-lg p-2 text-slate-500 transition hover:bg-brand-500/10 hover:text-brand-600" title="Lihat kinerja">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                                    </a>
                                    <a href="{{ route('employees.edit', $employee) }}" class="rounded-lg p-2 text-slate-500 transition hover:bg-brand-500/10 hover:text-brand-600" title="Edit">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/></svg>
                                    </a>
                                    <form method="POST" action="{{ route('employees.destroy', $employee) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-lg p-2 text-slate-500 transition hover:bg-rose-500/10 hover:text-rose-400" title="Hapus"
                                                data-confirm-delete="Hapus karyawan {{ $employee->name }}?">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-14 text-center text-slate-500">Belum ada karyawan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4">{{ $employees->links() }}</div>
    </div>
</div>
@endsection
