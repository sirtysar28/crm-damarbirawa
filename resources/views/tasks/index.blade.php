@extends('layouts.app')
@section('title', 'Tugas')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 animate-fade-up">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-slate-900">Tugas</h1>
            <p class="mt-1 text-sm text-slate-500">
                @if (auth()->user()->isAdmin())
                    Berikan &amp; pantau penugasan pegawai.
                @else
                    Daftar tugas yang diberikan pimpinan kepada Anda.
                @endif
            </p>
        </div>
        @if (auth()->user()->isAdmin())
            <a href="{{ route('tasks.create') }}" class="btn-primary">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                Beri Tugas
            </a>
        @endif
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.05s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Menunggu</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-slate-700">{{ $stats['pending'] }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.1s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Dikerjakan</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-sky-600">{{ $stats['on_progress'] }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.15s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Selesai</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-emerald-600">{{ $stats['completed'] }}</p>
        </div>
        <div class="stat-card p-5 animate-fade-up" style="animation-delay: 0.2s">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Terlambat</p>
            <p class="mt-2 font-display text-2xl font-extrabold text-rose-600">{{ $stats['overdue'] }}</p>
        </div>
    </div>

    {{-- Filter --}}
    <div class="card animate-fade-up" style="animation-delay: 0.1s">
        <form method="GET" class="flex flex-wrap gap-3 border-b border-slate-200 p-4" data-no-loader>
            <input type="text" name="q" value="{{ $q }}" class="input max-w-xs" placeholder="Cari judul / deskripsi…">
            <select name="status" class="input max-w-[11rem]">
                <option value="">Semua status</option>
                @foreach (\App\Models\Task::STATUS_LABELS as $val => $label)
                    <option value="{{ $val }}" {{ $status === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <select name="priority" class="input max-w-[11rem]">
                <option value="">Semua prioritas</option>
                @foreach (\App\Models\Task::PRIORITY_LABELS as $val => $label)
                    <option value="{{ $val }}" {{ $priority === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-ghost">Filter</button>
        </form>

        <div class="divide-y divide-slate-100">
            @forelse ($tasks as $task)
                <div class="flex flex-wrap items-center gap-4 p-4 sm:p-5 transition-colors hover:bg-brand-50/30">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('tasks.show', $task) }}" class="font-semibold text-slate-800 hover:text-brand-700 hover:underline">{{ $task->title }}</a>
                            <span class="badge {{ \App\Models\Task::priorityColor($task->priority) }}">{{ $task->priorityLabel() }}</span>
                            <span class="badge {{ \App\Models\Task::statusColor($task->status) }}">{{ $task->statusLabel() }}</span>
                            @if ($task->isOverdue())
                                <span class="badge bg-rose-100 text-rose-700">⚠ Terlambat</span>
                            @endif
                        </div>
                        <p class="mt-1 truncate text-sm text-slate-400">{{ $task->description ?? '—' }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                            <span>👤 {{ $task->employee?->name ?? $task->assignee?->name ?? 'Belum ditugaskan' }}</span>
                            @if ($task->due_date)
                                <span class="{{ $task->isOverdue() ? 'font-bold text-rose-500' : '' }}">📅 {{ $task->due_date->translatedFormat('d M Y') }}</span>
                            @endif
                            @if (auth()->user()->isAdmin() && $task->creator)
                                <span>oleh {{ $task->creator->name }}</span>
                            @endif
                        </div>

                        {{-- Progress bar --}}
                        <div class="mt-2.5 flex items-center gap-2">
                            <div class="h-1.5 max-w-xs flex-1 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $task->status === 'completed' ? 'bg-emerald-500' : 'bg-brand-500' }} transition-all duration-500" style="width: {{ $task->progress }}%"></div>
                            </div>
                            <span class="text-[11px] font-bold text-slate-500">{{ $task->progress }}%</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-1">
                        {{-- Update status cepat --}}
                        @if (in_array($task->status, ['pending', 'on_progress']))
                            @if (auth()->user()->isAdmin() || $task->assigned_to === auth()->id())
                                <form method="POST" action="{{ route('tasks.status', $task) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="completed">
                                    <button type="submit" class="rounded-lg p-2 text-slate-400 transition hover:bg-emerald-500/10 hover:text-emerald-500" title="Tandai selesai">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                    </button>
                                </form>
                            @endif
                        @endif

                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('tasks.edit', $task) }}" class="rounded-lg p-2 text-slate-500 transition hover:bg-brand-500/10 hover:text-brand-600" title="Edit">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/></svg>
                            </a>
                            <form method="POST" action="{{ route('tasks.destroy', $task) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded-lg p-2 text-slate-500 transition hover:bg-rose-500/10 hover:text-rose-400" title="Hapus"
                                        data-confirm-delete="Hapus tugas &quot;{{ $task->title }}&quot;?">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-16 text-center">
                    <p class="text-sm text-slate-500">Belum ada tugas.</p>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('tasks.create') }}" class="mt-3 inline-block text-sm font-semibold text-brand-600 hover:underline">+ Beri tugas pertama</a>
                    @endif
                </div>
            @endforelse
        </div>

        <div class="p-4">{{ $tasks->links() }}</div>
    </div>
</div>
@endsection
