@extends('layouts.app')
@section('title', $client->exists ? 'Edit Klien' : 'Tambah Klien')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="animate-fade-up">
        <a href="{{ route('clients.index') }}" class="mb-3 inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-slate-600">← Kembali</a>
        <h1 class="font-display text-2xl font-extrabold text-slate-900">{{ $client->exists ? 'Edit Klien' : 'Tambah Klien' }}</h1>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-600 animate-fade-in">
            <ul class="space-y-0.5">@foreach ($errors->all() as $e)<li>• {{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $client->exists ? route('clients.update', $client) : route('clients.store') }}"
          class="card space-y-5 p-6 animate-fade-up" style="animation-delay: 0.08s">
        @csrf
        @if ($client->exists) @method('PUT') @endif

        <div>
            <label class="label" for="company">Nama Perusahaan *</label>
            <input class="input" type="text" id="company" name="company" value="{{ old('company', $client->company) }}" required>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="contact_person">Nama Kontak</label>
                <input class="input" type="text" id="contact_person" name="contact_person" value="{{ old('contact_person', $client->contact_person) }}">
            </div>
            <div>
                <label class="label" for="tax_id">NPWP / Tax ID</label>
                <input class="input" type="text" id="tax_id" name="tax_id" value="{{ old('tax_id', $client->tax_id) }}">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="email">Email</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email', $client->email) }}">
            </div>
            <div>
                <label class="label" for="phone">Telepon</label>
                <input class="input" type="tel" id="phone" name="phone" value="{{ old('phone', $client->phone) }}">
            </div>
        </div>

        <div>
            <label class="label" for="address">Alamat</label>
            <textarea class="input" id="address" name="address" rows="2">{{ old('address', $client->address) }}</textarea>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <label class="label" for="city">Kota</label>
                <input class="input" type="text" id="city" name="city" value="{{ old('city', $client->city) }}">
            </div>
            <div>
                <label class="label" for="country">Negara</label>
                <input class="input" type="text" id="country" name="country" value="{{ old('country', $client->country ?? 'Indonesia') }}">
            </div>
            <div>
                <label class="label" for="status">Status</label>
                <select class="input" id="status" name="status">
                    <option value="active" {{ old('status', $client->status) === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ old('status', $client->status) === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
        </div>

        <div>
            <label class="label" for="notes">Catatan</label>
            <textarea class="input" id="notes" name="notes" rows="3">{{ old('notes', $client->notes) }}</textarea>
        </div>

        <div class="flex justify-end gap-3 border-t border-slate-200 pt-5">
            <a href="{{ route('clients.index') }}" class="btn-ghost">Batal</a>
            <button type="submit" class="btn-primary">{{ $client->exists ? 'Simpan Perubahan' : 'Tambah Klien' }}</button>
        </div>
    </form>
</div>
@endsection
