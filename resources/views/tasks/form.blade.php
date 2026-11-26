@extends('layouts.app')
@section('title', $task->exists ? 'Edit Tugas' : 'Beri Tugas')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="animate-fade-up">
        <a href="{{ route('tasks.index') }}" class="mb-3 inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-slate-600">← Kembali</a>
        <h1 class="font-display text-2xl font-extrabold text-slate-900">{{ $task->exists ? 'Edit Tugas' : 'Beri Tugas ke Pegawai' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Pimpinan menugaskan pekerjaan lengkap dengan tenggat &amp; prioritas.</p>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-600 animate-fade-in">
            <ul class="space-y-0.5">@foreach ($errors->all() as $e)<li>• {{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $task->exists ? route('tasks.update', $task) : route('tasks.store') }}"
          class="card space-y-5 p-6 animate-fade-up" style="animation-delay: 0.08s">
        @csrf
        @if ($task->exists) @method('PUT') @endif

        <div>
            <label class="label" for="title">Judul Tugas *</label>
            <input class="input" type="text" id="title" name="title" required
                   value="{{ old('title', $task->title) }}" placeholder="mis. Susun RAB proyek apartemen Seasons City">
        </div>

        <div>
            <label class="label" for="description">Deskripsi / Instruksi</label>
            <textarea class="input" id="description" name="description" rows="4"
                      placeholder="Jelaskan detail pekerjaan, deliverable, dan ekspektasi hasil…">{{ old('description', $task->description) }}</textarea>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="assigned_to">Pegawai (akun login) *</label>
                <select class="input" id="assigned_to" name="assigned_to" required>
                    <option value="">— Pilih pegawai —</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" {{ (string) old('assigned_to', $task->assigned_to) === (string) $user->id ? 'selected' : '' }}>
                            {{ $user->name }} ({{ ucfirst($user->role) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="employee_id">Data Karyawan (opsional)</label>
                <select class="input" id="employee_id" name="employee_id">
                    <option value="">— Tautkan ke data karyawan —</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" {{ (string) old('employee_id', $task->employee_id) === (string) $employee->id ? 'selected' : '' }}>
                            {{ $employee->name }}@if ($employee->position) — {{ $employee->position }}@endif
                        </option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-[11px] text-slate-400">Dipakai untuk rekap kinerja di modul Karyawan.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <label class="label" for="due_date">Tenggat</label>
                <input class="input" type="date" id="due_date" name="due_date"
                       value="{{ old('due_date', $task->due_date?->format('Y-m-d')) }}">
            </div>
            <div>
                <label class="label" for="priority">Prioritas *</label>
                <select class="input" id="priority" name="priority">
                    @foreach (\App\Models\Task::PRIORITY_LABELS as $val => $label)
                        <option value="{{ $val }}" {{ old('priority', $task->priority ?? 'medium') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="status">Status</label>
                <select class="input" id="status" name="status">
                    @foreach (\App\Models\Task::STATUS_LABELS as $val => $label)
                        <option value="{{ $val }}" {{ old('status', $task->status ?? 'pending') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($task->exists)
            <div>
                <label class="label" for="progress">Progres: <span id="progress-value" class="text-brand-600">{{ old('progress', $task->progress) }}%</span></label>
                <input class="w-full accent-brand-600" type="range" id="progress" name="progress" min="0" max="100" step="5"
                       value="{{ old('progress', $task->progress) }}" oninput="document.getElementById('progress-value').textContent = this.value + '%'">
            </div>
        @endif

        <div class="flex justify-end gap-3 border-t border-slate-200 pt-5">
            <a href="{{ route('tasks.index') }}" class="btn-ghost">Batal</a>
            <button type="submit" class="btn-primary">{{ $task->exists ? 'Simpan Perubahan' : 'Berikan Tugas' }}</button>
        </div>
    </form>
</div>
@endsection
