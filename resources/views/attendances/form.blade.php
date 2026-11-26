@extends('layouts.app')
@section('title', $attendance->exists ? 'Edit Absensi' : 'Catat Absensi')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="animate-fade-up">
        <a href="{{ route('attendances.index') }}" class="mb-3 inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-slate-600">← Kembali</a>
        <h1 class="font-display text-2xl font-extrabold text-slate-900">{{ $attendance->exists ? 'Edit Absensi' : 'Catat Absensi' }}</h1>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-600 animate-fade-in">
            <ul class="space-y-0.5">@foreach ($errors->all() as $e)<li>• {{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $attendance->exists ? route('attendances.update', $attendance) : route('attendances.store') }}"
          class="card space-y-5 p-6 animate-fade-up" style="animation-delay: 0.08s">
        @csrf
        @if ($attendance->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="label" for="employee_id">Karyawan *</label>
                <select class="input" id="employee_id" name="employee_id" required>
                    <option value="">— Pilih karyawan —</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" {{ (string) old('employee_id', $attendance->employee_id) === (string) $employee->id ? 'selected' : '' }}>
                            {{ $employee->name }}@if ($employee->position) — {{ $employee->position }}@endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="date">Tanggal *</label>
                <input class="input" type="date" id="date" name="date" required
                       value="{{ old('date', $attendance->date?->format('Y-m-d')) }}">
            </div>
            <div>
                <label class="label" for="status">Status *</label>
                <select class="input" id="status" name="status">
                    @foreach (\App\Models\Attendance::STATUS_LABELS as $val => $label)
                        <option value="{{ $val }}" {{ old('status', $attendance->status ?? 'present') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="check_in">Jam Masuk</label>
                <input class="input" type="time" id="check_in" name="check_in" value="{{ old('check_in', $attendance->check_in) }}">
            </div>
            <div>
                <label class="label" for="check_out">Jam Pulang</label>
                <input class="input" type="time" id="check_out" name="check_out" value="{{ old('check_out', $attendance->check_out) }}">
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="notes">Catatan</label>
                <textarea class="input" id="notes" name="notes" rows="2"
                          placeholder="mis. lembur sampai 21.00, izin acara keluarga…">{{ old('notes', $attendance->notes) }}</textarea>
            </div>
        </div>

        <div class="flex justify-end gap-3 border-t border-slate-200 pt-5">
            <a href="{{ route('attendances.index') }}" class="btn-ghost">Batal</a>
            <button type="submit" class="btn-primary">{{ $attendance->exists ? 'Simpan Perubahan' : 'Simpan Absensi' }}</button>
        </div>
    </form>
</div>
@endsection
