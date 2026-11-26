@extends('layouts.app')
@section('title', 'Absensi Karyawan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 animate-fade-up">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-slate-900">Absensi Karyawan</h1>
            <p class="mt-1 text-sm text-slate-500">Catat kehadiran harian pegawai.</p>
        </div>
        <a href="{{ route('attendances.create') }}" class="btn-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Catat Absensi
        </a>
    </div>

    <div class="card animate-fade-up" style="animation-delay: 0.06s">
        <form method="GET" class="flex flex-wrap gap-3 border-b border-slate-200 p-4" data-no-loader>
            <div>
                <label class="label" for="f-date">Tanggal</label>
                <input class="input" type="date" id="f-date" name="date" value="{{ $date }}">
            </div>
            <div>
                <label class="label" for="f-status">Status</label>
                <select class="input" id="f-status" name="status">
                    <option value="">Semua</option>
                    @foreach (\App\Models\Attendance::STATUS_LABELS as $val => $label)
                        <option value="{{ $val }}" {{ $status === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-ghost">Filter</button>
                <a href="{{ route('attendances.index') }}" class="btn-ghost">Reset</a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr><th>Tanggal</th><th>Karyawan</th><th>Jabatan</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Catatan</th><th class="!text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($attendances as $a)
                        <tr>
                            <td>{{ $a->date->translatedFormat('d M Y') }}</td>
                            <td class="font-semibold text-slate-700">{{ $a->employee?->name ?? '—' }}</td>
                            <td class="text-slate-500">{{ $a->employee?->position ?? '—' }}</td>
                            <td>{{ $a->check_in ?? '—' }}</td>
                            <td>{{ $a->check_out ?? '—' }}</td>
                            <td><span class="badge {{ \App\Models\Attendance::statusColor($a->status) }}">{{ $a->statusLabel() }}</span></td>
                            <td class="max-w-[16rem] truncate text-slate-400">{{ $a->notes ?? '—' }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('attendances.edit', $a) }}" class="rounded-lg p-2 text-slate-500 transition hover:bg-brand-500/10 hover:text-brand-600" title="Edit">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/></svg>
                                    </a>
                                    <form method="POST" action="{{ route('attendances.destroy', $a) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-lg p-2 text-slate-500 transition hover:bg-rose-500/10 hover:text-rose-400" title="Hapus"
                                                data-confirm-delete="Hapus absensi {{ $a->employee?->name }} tanggal {{ $a->date->format('d/m/Y') }}?">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-14 text-center text-slate-500">Belum ada absensi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4">{{ $attendances->links() }}</div>
    </div>
</div>
@endsection
