@extends('layouts.app')
@section('title', $employee->exists ? 'Edit Karyawan' : 'Tambah Karyawan')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <div class="animate-fade-up">
        <a href="{{ route('employees.index') }}" class="mb-3 inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-slate-600">← Kembali</a>
        <h1 class="font-display text-2xl font-extrabold text-slate-900">{{ $employee->exists ? 'Edit Karyawan' : 'Tambah Karyawan' }}</h1>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-600 animate-fade-in">
            <ul class="space-y-0.5">@foreach ($errors->all() as $e)<li>• {{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $employee->exists ? route('employees.update', $employee) : route('employees.store') }}"
          class="card space-y-5 p-6 animate-fade-up" style="animation-delay: 0.08s">
        @csrf
        @if ($employee->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="name">Nama Lengkap *</label>
                <input class="input" type="text" id="name" name="name" required
                       value="{{ old('name', $employee->name) }}" placeholder="mis. Budi Santoso">
            </div>
            <div>
                <label class="label" for="position">Jabatan</label>
                <input class="input" type="text" id="position" name="position"
                       value="{{ old('position', $employee->position) }}" placeholder="mis. Drafter / Site Engineer">
            </div>
            <div>
                <label class="label" for="department">Divisi / Departemen</label>
                <input class="input" type="text" id="department" name="department"
                       value="{{ old('department', $employee->department) }}" placeholder="mis. Teknis, Finansial, Umum">
            </div>
            <div>
                <label class="label" for="user_id">Akun Login Terkait</label>
                <select class="input" id="user_id" name="user_id">
                    <option value="">— Tidak ada —</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" {{ (string) old('user_id', $employee->user_id) === (string) $user->id ? 'selected' : '' }}>
                            {{ $user->name }} — {{ $user->email }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-[11px] text-slate-400">Dipakai untuk menautkan tugas dari akun login.</p>
            </div>
            <div>
                <label class="label" for="email">Email</label>
                <input class="input" type="email" id="email" name="email"
                       value="{{ old('email', $employee->email) }}" placeholder="budi@damarbirawa.com">
            </div>
            <div>
                <label class="label" for="phone">Telepon</label>
                <input class="input" type="tel" id="phone" name="phone"
                       value="{{ old('phone', $employee->phone) }}" placeholder="08xx-xxxx-xxxx">
            </div>
            <div>
                <label class="label" for="join_date">Tanggal Masuk</label>
                <input class="input" type="date" id="join_date" name="join_date"
                       value="{{ old('join_date', $employee->join_date?->format('Y-m-d')) }}">
            </div>
            <div>
                <label class="label" for="base_salary">Gaji Pokok (Rp)</label>
                <input class="input" type="number" id="base_salary" name="base_salary" min="0" step="0.01"
                       value="{{ old('base_salary', $employee->base_salary) }}">
            </div>
            <div>
                <label class="label" for="status">Status Kepegawaian *</label>
                <select class="input" id="status" name="status">
                    @foreach (\App\Models\Employee::STATUS_LABELS as $val => $label)
                        <option value="{{ $val }}" {{ old('status', $employee->status ?? 'active') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="address">Alamat</label>
                <textarea class="input" id="address" name="address" rows="2">{{ old('address', $employee->address) }}</textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="notes">Catatan</label>
                <textarea class="input" id="notes" name="notes" rows="2">{{ old('notes', $employee->notes) }}</textarea>
            </div>
        </div>

        <div class="flex justify-end gap-3 border-t border-slate-200 pt-5">
            <a href="{{ route('employees.index') }}" class="btn-ghost">Batal</a>
            <button type="submit" class="btn-primary">{{ $employee->exists ? 'Simpan Perubahan' : 'Simpan' }}</button>
        </div>
    </form>
</div>
@endsection
