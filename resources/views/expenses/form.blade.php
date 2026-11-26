@extends('layouts.app')
@section('title', $expense->exists ? 'Edit Pengeluaran' : 'Catat Pengeluaran')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="animate-fade-up">
        <a href="{{ route('expenses.index') }}" class="mb-3 inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-slate-600">← Kembali</a>
        <h1 class="font-display text-2xl font-extrabold text-slate-900">{{ $expense->exists ? 'Edit Pengeluaran' : 'Catat Pengeluaran' }}</h1>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-600 animate-fade-in">
            <ul class="space-y-0.5">@foreach ($errors->all() as $e)<li>• {{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}"
          class="card space-y-5 p-6 animate-fade-up" style="animation-delay: 0.08s">
        @csrf
        @if ($expense->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="category">Kategori *</label>
                <input class="input" type="text" id="category" name="category" list="category-suggestions"
                       value="{{ old('category', $expense->category) }}" placeholder="mis. Operasional, Gaji, Sewa…" required>
                <datalist id="category-suggestions">
                    <option value="Operasional"></option>
                    <option value="Gaji & Benefit"></option>
                    <option value="Sewa Kantor"></option>
                    <option value="Pemasaran"></option>
                    <option value="Transportasi"></option>
                    <option value="Perlengkapan"></option>
                </datalist>
            </div>
            <div>
                <label class="label" for="amount">Jumlah (Rp) *</label>
                <input class="input" type="number" id="amount" name="amount" min="0" step="0.01"
                       value="{{ old('amount', $expense->amount) }}" required>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="expense_date">Tanggal *</label>
                <input class="input" type="date" id="expense_date" name="expense_date"
                       value="{{ old('expense_date', $expense->expense_date?->format('Y-m-d')) }}" required>
            </div>
            <div>
                <label class="label" for="client_id">Klien Terkait (opsional)</label>
                <select class="input" id="client_id" name="client_id">
                    <option value="">— Umum —</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}" {{ (string) old('client_id', $expense->client_id) === (string) $client->id ? 'selected' : '' }}>{{ $client->company }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="label" for="description">Deskripsi</label>
            <textarea class="input" id="description" name="description" rows="2">{{ old('description', $expense->description) }}</textarea>
        </div>

        <div class="flex justify-end gap-3 border-t border-slate-200 pt-5">
            <a href="{{ route('expenses.index') }}" class="btn-ghost">Batal</a>
            <button type="submit" class="btn-primary">{{ $expense->exists ? 'Simpan Perubahan' : 'Simpan' }}</button>
        </div>
    </form>
</div>
@endsection
