@extends('install.layout', ['step' => 3, 'title' => 'Aplikasi & Admin'])

@section('content')
    <h2 class="font-display text-xl font-extrabold text-slate-900">Langkah 3 — Aplikasi &amp; Akun Admin</h2>
    <p class="mb-6 mt-1 text-sm text-slate-500">Identitas aplikasi dan akun administrator pertama Anda.</p>

    <form method="POST" action="{{ route('install.account') }}" class="card space-y-4 p-6">
        @csrf
        {{-- bawa data db dari langkah 2 --}}
        <input type="hidden" name="db_connection" value="{{ $db['db_connection'] }}">
        <input type="hidden" name="db_host" value="{{ $db['db_host'] ?? '' }}">
        <input type="hidden" name="db_port" value="{{ $db['db_port'] ?? '' }}">
        <input type="hidden" name="db_database" value="{{ $db['db_database'] }}">
        <input type="hidden" name="db_username" value="{{ $db['db_username'] ?? '' }}">
        <input type="hidden" name="db_password" value="{{ $db['db_password'] ?? '' }}">

        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-[12px] font-medium text-emerald-700">
            ✓ Database <strong>{{ $db['db_database'] }}</strong>@if (($db['db_host'] ?? '') && ($db['db_host'] ?? '') !== 'localhost') @ {{ $db['db_host'] ?? '' }} @endif terhubung
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="app_name">Nama Aplikasi</label>
                <input class="input" type="text" id="app_name" name="app_name" value="{{ old('app_name', 'DBK CRM') }}" required>
            </div>
            <div>
                <label class="label" for="app_url">URL Aplikasi</label>
                <input class="input" type="url" id="app_url" name="app_url" value="{{ old('app_url', request()->getSchemeAndHttpHost()) }}" required>
            </div>
        </div>

        <div>
            <label class="label" for="company_name">Nama Perusahaan</label>
            <input class="input" type="text" id="company_name" name="company_name" value="{{ old('company_name', 'PT. DAMAR BIRAWA KARYA') }}" required>
            <p class="mt-1 text-[11px] text-slate-400">Dipakai di dokumen resmi (penawaran, invoice, kwitansi) — bisa diganti lagi nanti.</p>
        </div>

        <div class="border-t border-slate-200 pt-4">
            <p class="mb-3 font-display text-[13px] font-bold text-slate-800">Akun Administrator</p>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="admin_name">Nama Lengkap</label>
                    <input class="input" type="text" id="admin_name" name="admin_name" value="{{ old('admin_name', 'Administrator') }}" required>
                </div>
                <div>
                    <label class="label" for="admin_email">Email</label>
                    <input class="input" type="email" id="admin_email" name="admin_email" value="{{ old('admin_email') }}" placeholder="admin@perusahaan.com" required>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="admin_password">Password</label>
                    <input class="input" type="password" id="admin_password" name="admin_password" placeholder="min. 8 karakter" autocomplete="new-password" required>
                </div>
                <div>
                    <label class="label" for="admin_password_confirmation">Ulangi Password</label>
                    <input class="input" type="password" id="admin_password_confirmation" name="admin_password_confirmation" placeholder="ulangi password" autocomplete="new-password" required>
                </div>
            </div>
        </div>

        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
            <input type="checkbox" name="demo_data" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" {{ old('demo_data') ? 'checked' : '' }}>
            <span>
                <span class="block text-[13px] font-semibold text-slate-700">Sertakan data contoh</span>
                <span class="block text-[11px] text-slate-400">Klien demo, penawaran SLF RSUD Ciracas, invoice &amp; pengeluaran contoh — cocok untuk mencoba. Bisa dihapus kapan saja.</span>
            </span>
        </label>

        <div class="flex justify-end border-t border-slate-200 pt-4">
            <button type="submit" class="btn-primary">Tinjau &amp; Install →</button>
        </div>
    </form>
@endsection
