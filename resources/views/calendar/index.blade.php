@extends('layouts.app')
@section('title', 'Kalender Aktivitas')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4 animate-fade-up">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-slate-900">Kalender Aktivitas</h1>
            <p class="mt-1 text-sm text-slate-500">Tagihan jatuh tempo, tenggat tugas, penawaran &amp; pengeluaran dalam satu tampilan.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('calendar.index', ['month' => $month == 1 ? 12 : $month - 1, 'year' => $month == 1 ? $year - 1 : $year]) }}" class="btn-ghost !px-3" title="Bulan sebelumnya">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
            </a>
            <span class="min-w-[10rem] text-center font-display text-sm font-bold capitalize text-slate-800">{{ $periodLabel }} {{ $year }}</span>
            <a href="{{ route('calendar.index', ['month' => $month == 12 ? 1 : $month + 1, 'year' => $month == 12 ? $year + 1 : $year]) }}" class="btn-ghost !px-3" title="Bulan berikutnya">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
            <a href="{{ route('calendar.index') }}" class="btn-ghost">Hari Ini</a>
        </div>
    </div>

    {{-- Legenda --}}
    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 animate-fade-up text-xs text-slate-500" style="animation-delay: 0.04s">
        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-brand-500"></span> Tagihan / Invoice ({{ $counts['invoice'] }})</span>
        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-violet-500"></span> Tugas ({{ $counts['task'] }})</span>
        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-cyan-500"></span> Penawaran ({{ $counts['penawaran'] }})</span>
        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-400"></span> Pengeluaran ({{ $counts['expense'] }})</span>
    </div>

    {{-- Grid kalender --}}
    <div class="card overflow-hidden animate-fade-up" style="animation-delay: 0.08s">
        <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50/70">
            @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $day)
                <div class="px-2 py-2.5 text-center text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">{{ $day }}</div>
            @endforeach
        </div>
        <div class="grid grid-cols-7">
            @foreach ($grid as $cell)
                <div class="min-h-[6.5rem] border-b border-r border-slate-100 p-1.5 {{ $cell['inMonth'] ? 'bg-white' : 'bg-slate-50/50' }} {{ $loop->iteration % 7 === 0 ? 'border-r-0' : '' }}">
                    <div class="mb-1 flex items-center justify-between px-1">
                        <span class="text-xs font-bold {{ $cell['isToday'] ? 'flex h-6 w-6 items-center justify-center rounded-full bg-brand-600 text-white' : ($cell['inMonth'] ? 'text-slate-600' : 'text-slate-300') }}">
                            {{ $cell['day'] }}
                        </span>
                        @if ($cell['isToday'])
                            <span class="text-[9px] font-bold uppercase tracking-wider text-brand-600">Hari ini</span>
                        @endif
                    </div>
                    <div class="space-y-1">
                        @foreach ($cell['events']->take(3) as $event)
                            @php
                                $eventClasses = match($event['type']) {
                                    'invoice' => 'bg-brand-500/15 text-brand-700',
                                    'task' => 'bg-violet-500/15 text-violet-700',
                                    'penawaran' => 'bg-cyan-500/15 text-cyan-700',
                                    'expense' => 'bg-rose-400/15 text-rose-600',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                                if (in_array($event['type'], ['invoice', 'task'], true) && ! $event['paid']) {
                                    $eventClasses .= $event['type'] === 'invoice'
                                        ? ' ring-1 ring-brand-500/50'
                                        : ' ring-1 ring-violet-500/50';
                                }
                                $eventIcon = ($event['type'] === 'invoice' && ! $event['paid']) ? '💰'
                                    : (($event['type'] === 'task' && ! $event['paid']) ? '⏰' : '');
                            @endphp
                            <a href="{{ $event['url'] }}" title="{{ $event['label'] }} — {{ $event['detail'] }}"
                               class="block truncate rounded-md px-1.5 py-1 text-[10px] font-semibold transition hover:brightness-95 {{ $eventClasses }}">
                                @if ($eventIcon){{ $eventIcon }}@endif
                                {{ $event['label'] }}
                            </a>
                        @endforeach
                        @if ($cell['events']->count() > 3)
                            <p class="px-1.5 text-[10px] font-semibold text-slate-400">+{{ $cell['events']->count() - 3 }} lainnya</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Ringkasan tagihan bulan ini --}}
    @php
        $dueEvents = collect($grid)->flatMap->events->where('type', 'invoice');
        $unpaidTotal = $dueEvents->where('paid', false)->sum('amount');
    @endphp
    @if ($dueEvents->isNotEmpty())
        <div class="card flex flex-wrap items-center gap-x-8 gap-y-3 p-5 animate-fade-up" style="animation-delay: 0.12s">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tagihan bulan ini</p>
                <p class="mt-1 font-display text-xl font-extrabold text-slate-900">{{ $dueEvents->count() }} invoice</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Belum lunas</p>
                <p class="mt-1 font-display text-xl font-extrabold text-rose-600">Rp {{ number_format($unpaidTotal, 0, ',', '.') }}</p>
            </div>
            <a href="{{ route('invoices.index') }}" class="btn-ghost ml-auto">Lihat semua invoice →</a>
        </div>
    @endif
</div>
@endsection
