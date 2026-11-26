@extends('layouts.app')
@section('title', 'Leads')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 animate-fade-up">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-slate-900">Leads</h1>
            <p class="mt-1 text-sm text-slate-500">Pantau prospek dan saluran penjualan Anda.</p>
        </div>
        <a href="{{ route('leads.create') }}" class="btn-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Tambah Lead
        </a>
    </div>

    <div class="card animate-fade-up" style="animation-delay: 0.08s">
        <form method="GET" class="flex flex-wrap gap-3 border-b border-slate-200 p-4" data-no-loader>
            <input type="text" name="q" value="{{ $q }}" class="input max-w-xs" placeholder="Cari nama, perusahaan, email…">
            <select name="status" class="input max-w-[180px]">
                <option value="">Semua Status</option>
                @foreach (\App\Models\Lead::STATUSES as $s)
                    <option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-ghost">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr><th>Nama</th><th>Perusahaan</th><th>Kontak</th><th>Sumber</th><th>Nilai Estimasi</th><th>PIC</th><th>Status</th><th class="!text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($leads as $lead)
                        @php $badge = match($lead->status) {
                            'new' => 'bg-sky-500/15 text-sky-600',
                            'contacted' => 'bg-indigo-500/15 text-indigo-600',
                            'qualified' => 'bg-violet-500/15 text-violet-600',
                            'proposal' => 'bg-amber-500/15 text-amber-600',
                            'won' => 'bg-emerald-500/15 text-emerald-600',
                            'lost' => 'bg-rose-500/15 text-rose-600',
                        }; @endphp
                        <tr class="animate-fade-in" style="animation-delay: {{ $loop->iteration * 0.03 }}s">
                            <td class="font-semibold text-slate-900">{{ $lead->name }}</td>
                            <td>{{ $lead->company ?? '—' }}</td>
                            <td class="text-slate-400">
                                @if ($lead->email)<div class="text-xs">{{ $lead->email }}</div>@endif
                                @if ($lead->phone)<div class="text-xs">{{ $lead->phone }}</div>@endif
                                @unless ($lead->email || $lead->phone)— @endunless
                            </td>
                            <td>{{ $lead->source ?? '—' }}</td>
                            <td class="font-semibold text-slate-700">Rp {{ number_format($lead->estimated_value, 0, ',', '.') }}</td>
                            <td class="text-slate-400">{{ $lead->assignee?->name ?? '—' }}</td>
                            <td><span class="badge {{ $badge }}">{{ strtoupper($lead->status) }}</span></td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('leads.edit', $lead) }}" class="rounded-lg p-2 text-slate-500 transition hover:bg-brand-500/10 hover:text-brand-600" title="Edit">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/></svg>
                                    </a>
                                    <form method="POST" action="{{ route('leads.destroy', $lead) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-lg p-2 text-slate-500 transition hover:bg-rose-500/10 hover:text-rose-400" title="Hapus"
                                                data-confirm-delete="Hapus lead {{ $lead->name }}?">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-14 text-center text-slate-600">Tidak ada lead ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4">{{ $leads->links() }}</div>
    </div>
</div>
@endsection
