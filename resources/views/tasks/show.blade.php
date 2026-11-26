@extends('layouts.app')
@section('title', 'Detail Tugas')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="animate-fade-up">
        <a href="{{ route('tasks.index') }}" class="mb-3 inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-slate-600">← Kembali ke daftar tugas</a>
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="font-display text-2xl font-extrabold text-slate-900">{{ $task->title }}</h1>
            <span class="badge {{ \App\Models\Task::priorityColor($task->priority) }}">{{ $task->priorityLabel() }}</span>
            <span class="badge {{ \App\Models\Task::statusColor($task->status) }}">{{ $task->statusLabel() }}</span>
            @if ($task->isOverdue())
                <span class="badge bg-rose-100 text-rose-700">⚠ Terlambat</span>
            @endif
        </div>
    </div>

    <div class="card space-y-5 p-6 animate-fade-up" style="animation-delay: 0.06s">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <p class="label">Ditugaskan kepada</p>
                <p class="text-sm font-semibold text-slate-700">{{ $task->employee?->name ?? $task->assignee?->name ?? '—' }}</p>
            </div>
            <div>
                <p class="label">Diberikan oleh</p>
                <p class="text-sm font-semibold text-slate-700">{{ $task->creator?->name ?? '—' }}</p>
            </div>
            <div>
                <p class="label">Tenggat</p>
                <p class="text-sm font-semibold {{ $task->isOverdue() ? 'text-rose-600' : 'text-slate-700' }}">
                    {{ $task->due_date?->translatedFormat('l, d F Y') ?? 'Tanpa tenggat' }}
                </p>
            </div>
            <div>
                <p class="label">Selesai pada</p>
                <p class="text-sm font-semibold text-slate-700">{{ $task->completed_at?->translatedFormat('d M Y H:i') ?? '—' }}</p>
            </div>
        </div>

        <div>
            <p class="label">Deskripsi</p>
            <p class="whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $task->description ?? 'Tidak ada deskripsi.' }}</p>
        </div>

        <div>
            <div class="mb-2 flex items-center justify-between">
                <p class="label !mb-0">Progres</p>
                <span class="text-sm font-bold text-brand-600">{{ $task->progress }}%</span>
            </div>
            <div class="h-3 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full {{ $task->status === 'completed' ? 'bg-emerald-500' : 'bg-gradient-to-r from-brand-400 to-brand-600' }} transition-all duration-700" style="width: {{ $task->progress }}%"></div>
            </div>
        </div>
    </div>

    {{-- Update progres (pegawai pemilik tugas atau admin) --}}
    @if (auth()->user()->isAdmin() || $task->assigned_to === auth()->id())
        <form method="POST" action="{{ route('tasks.status', $task) }}" class="card space-y-4 p-6 animate-fade-up" style="animation-delay: 0.12s">
            @csrf
            <h2 class="font-display text-sm font-bold text-slate-900">Perbarui Progres</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="upd-status">Status</label>
                    <select class="input" id="upd-status" name="status">
                        @foreach (\App\Models\Task::STATUS_LABELS as $val => $label)
                            <option value="{{ $val }}" {{ $task->status === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="upd-progress">Progres (%)</label>
                    <input class="input" type="number" id="upd-progress" name="progress" min="0" max="100" step="5" value="{{ $task->progress }}">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn-primary">Simpan Progres</button>
            </div>
        </form>
    @endif

    @if (auth()->user()->isAdmin())
        <div class="flex justify-end gap-3">
            <a href="{{ route('tasks.edit', $task) }}" class="btn-ghost">Edit Tugas</a>
            <form method="POST" action="{{ route('tasks.destroy', $task) }}">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger" data-confirm-delete="Hapus tugas &quot;{{ $task->title }}&quot;?">Hapus</button>
            </form>
        </div>
    @endif
</div>
@endsection
