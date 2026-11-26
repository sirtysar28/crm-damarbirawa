@extends('layouts.app')
@section('title', $lead->exists ? 'Edit Lead' : 'Tambah Lead')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="animate-fade-up">
        <a href="{{ route('leads.index') }}" class="mb-3 inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-slate-600">← Kembali</a>
        <h1 class="font-display text-2xl font-extrabold text-slate-900">{{ $lead->exists ? 'Edit Lead' : 'Tambah Lead' }}</h1>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-600 animate-fade-in">
            <ul class="space-y-0.5">@foreach ($errors->all() as $e)<li>• {{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $lead->exists ? route('leads.update', $lead) : route('leads.store') }}"
          class="card space-y-5 p-6 animate-fade-up" style="animation-delay: 0.08s">
        @csrf
        @if ($lead->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="name">Nama Lead *</label>
                <input class="input" type="text" id="name" name="name" value="{{ old('name', $lead->name) }}" required>
            </div>
            <div>
                <label class="label" for="company">Perusahaan</label>
                <input class="input" type="text" id="company" name="company" value="{{ old('company', $lead->company) }}">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="email">Email</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email', $lead->email) }}">
            </div>
            <div>
                <label class="label" for="phone">Telepon</label>
                <input class="input" type="tel" id="phone" name="phone" value="{{ old('phone', $lead->phone) }}">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <label class="label" for="source">Sumber</label>
                <select class="input" id="source" name="source">
                    @foreach ((['' => '— Pilih —'] + ['Website', 'Referral', 'Iklan', 'Media Sosial', 'Pameran', 'Lainnya']) as $s)
                        <option value="{{ $s }}" {{ old('source', $lead->source) === $s ? 'selected' : '' }}>{{ $s }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="status">Status *</label>
                <select class="input" id="status" name="status">
                    @foreach (\App\Models\Lead::STATUSES as $s)
                        <option value="{{ $s }}" {{ old('status', $lead->status ?? 'new') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="estimated_value">Nilai Estimasi (Rp)</label>
                <input class="input" type="number" id="estimated_value" name="estimated_value" min="0" step="1000"
                       value="{{ old('estimated_value', $lead->estimated_value) }}">
            </div>
        </div>

        <div>
            <label class="label" for="assigned_to">Ditugaskan Kepada</label>
            <select class="input" id="assigned_to" name="assigned_to">
                <option value="">— Belum ditugaskan —</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" {{ (string) old('assigned_to', $lead->assigned_to) === (string) $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="label" for="notes">Catatan</label>
            <textarea class="input" id="notes" name="notes" rows="3">{{ old('notes', $lead->notes) }}</textarea>
        </div>

        <div class="flex justify-end gap-3 border-t border-slate-200 pt-5">
            <a href="{{ route('leads.index') }}" class="btn-ghost">Batal</a>
            <button type="submit" class="btn-primary">{{ $lead->exists ? 'Simpan Perubahan' : 'Tambah Lead' }}</button>
        </div>
    </form>
</div>
@endsection
