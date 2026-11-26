@extends('layouts.app')
@section('title', 'Penawaran')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 animate-fade-up">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-slate-900">Penawaran</h1>
            <p class="mt-1 text-sm text-slate-500">Dokumen penawaran resmi (PNW + RAB + Rekapitulasi) format DBK.</p>
        </div>
        <a href="{{ route('penawarans.create') }}" class="btn-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Buat Penawaran
        </a>
    </div>

    <div class="card animate-fade-up" style="animation-delay: 0.08s">
        <form method="GET" class="flex flex-wrap gap-3 border-b border-slate-200 p-4" data-no-loader>
            <input type="text" name="q" value="{{ $q }}" class="input max-w-xs" placeholder="Cari nomor / pekerjaan / klien…">
            <select name="status" class="input max-w-[170px]">
                <option value="">Semua Status</option>
                @foreach (\App\Models\Penawaran::STATUSES as $s)
                    <option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-ghost">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr><th>Nomor</th><th>Klien</th><th>Pekerjaan</th><th>Tanggal</th><th>Grand Total</th><th>Termin</th><th>Status</th><th class="!text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($penawarans as $p)
                        @php
                            $badge = match($p->status) {
                                'draft' => 'bg-slate-500/15 text-slate-600',
                                'sent' => 'bg-sky-500/15 text-sky-600',
                                'won' => 'bg-emerald-500/15 text-emerald-600',
                                'lost' => 'bg-rose-500/15 text-rose-600',
                            };
                            $invoiced = $p->invoices->pluck('termin_no')->filter()->flip();
                        @endphp
                        <tr class="animate-fade-in" style="animation-delay: {{ $loop->iteration * 0.03 }}s">
                            <td class="font-display font-bold text-slate-900">{{ $p->number }}</td>
                            <td>{{ $p->client?->company ?? '—' }}</td>
                            <td class="max-w-[220px] truncate">{{ $p->work_title }}</td>
                            <td>{{ $p->date->translatedFormat('d M Y') }}</td>
                            <td class="font-semibold text-slate-800">Rp {{ number_format($p->grand_total, 0, ',', '.') }}</td>
                            <td>
                                <div class="flex gap-1">
                                    @foreach ([1, 2, 3] as $t)
                                        @php $pct = $p->{"termin{$t}"}; @endphp
                                        @if ($invoiced->has($t))
                                            <span class="badge bg-emerald-500/15 text-emerald-600" title="Invoice termin sudah dibuat">T{{ $t }} {{ $pct }}%✓</span>
                                        @else
                                            <a href="{{ route('invoices.create', ['penawaran' => $p->id, 'termin' => $t]) }}"
                                               class="badge bg-slate-500/10 text-slate-500 transition hover:bg-brand-500/15 hover:text-brand-600"
                                               title="Buat invoice Termin {{ ['I','II','III'][$t-1] }} ({{ $pct }}%)">T{{ $t }} {{ $pct }}%</a>
                                        @endif
                                    @endforeach
                                </div>
                            </td>
                            <td><span class="badge {{ $badge }}">{{ strtoupper($p->status) }}</span></td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('penawarans.print', $p) }}" target="_blank"
                                       class="rounded-lg p-2 text-slate-500 transition hover:bg-emerald-500/10 hover:text-emerald-600" title="Cetak dokumen (PNW + RAB + Rekap)">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.4 42.4 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.32 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Z"/></svg>
                                    </a>
                                    <a href="{{ route('penawarans.export', $p) }}"
                                       class="rounded-lg p-2 text-slate-500 transition hover:bg-emerald-500/10 hover:text-emerald-600" title="Export ke Excel (.xlsx) — PNW + BOQ + Rekap">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 3.5-3.5M12 15l-3.5-3.5M3.75 16.5v2.25A2.25 2.25 0 0 0 6 21h12a2.25 2.25 0 0 0 2.25-2.25V16.5"/></svg>
                                    </a>
                                    <a href="{{ route('penawarans.edit', $p) }}" class="rounded-lg p-2 text-slate-500 transition hover:bg-brand-500/10 hover:text-brand-600" title="Edit">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/></svg>
                                    </a>
                                    <form method="POST" action="{{ route('penawarans.destroy', $p) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-lg p-2 text-slate-500 transition hover:bg-rose-500/10 hover:text-rose-600" title="Hapus"
                                                data-confirm-delete="Hapus penawaran {{ $p->number }}?">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-14 text-center text-slate-400">Belum ada penawaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4">{{ $penawarans->links() }}</div>
    </div>
</div>
@endsection
