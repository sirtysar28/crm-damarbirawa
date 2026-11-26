@extends('layouts.app')
@section('title', 'Log Aktivitas')

@section('content')
<div class="space-y-6">
    <div class="animate-fade-up">
        <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-brand-600">Sistem</p>
        <h1 class="mt-1 font-display text-2xl font-extrabold text-slate-900">Log Aktivitas</h1>
        <p class="mt-1 text-sm text-slate-500">Jejak seluruh aksi penting pengguna di aplikasi.</p>
    </div>

    <div class="card animate-fade-up" style="animation-delay: 0.06s">
        <form method="GET" class="flex flex-wrap gap-3 border-b border-slate-200 p-4" data-no-loader>
            <input type="text" name="q" value="{{ $q }}" class="input max-w-xs" placeholder="Cari aksi / deskripsi…">
            <select name="module" class="input max-w-[10rem]">
                <option value="">Semua modul</option>
                @foreach ($modules as $m)
                    <option value="{{ $m }}" {{ $module === $m ? 'selected' : '' }}>{{ ucfirst($m) }}</option>
                @endforeach
            </select>
            <select name="user" class="input max-w-[12rem]">
                <option value="">Semua pengguna</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" {{ $user == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                @endforeach
            </select>
            <input type="date" name="date" value="{{ $date }}" class="input max-w-[11rem]">
            <button type="submit" class="btn-ghost">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Modul</th><th>Deskripsi</th><th>IP</th></tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap text-slate-500">{{ $log->created_at->translatedFormat('d M Y H:i') }}</td>
                            <td>
                                <span class="font-semibold text-slate-700">{{ $log->user?->name ?? 'Sistem' }}</span>
                            </td>
                            <td>
                                <span class="badge {{ match($log->action) {
                                    'create' => 'bg-emerald-100 text-emerald-700',
                                    'update' => 'bg-sky-100 text-sky-700',
                                    'delete' => 'bg-rose-100 text-rose-700',
                                    'login' => 'bg-violet-100 text-violet-700',
                                    default => 'bg-slate-100 text-slate-600',
                                } }}">{{ $log->action }}</span>
                            </td>
                            <td><span class="badge bg-slate-100 text-slate-500">{{ $log->module ?? '—' }}</span></td>
                            <td class="max-w-[22rem] text-slate-600">{{ $log->description ?? '—' }}</td>
                            <td class="text-xs text-slate-400">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-14 text-center text-slate-500">Belum ada aktivitas tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
