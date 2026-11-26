@extends('install.layout', ['step' => 3, 'title' => 'Konfirmasi Install'])

@section('content')
    <h2 class="font-display text-xl font-extrabold text-slate-900">Langkah 4 — Konfirmasi &amp; Install</h2>
    <p class="mb-6 mt-1 text-sm text-slate-500">Periksa ringkasan, lalu jalankan install. <strong class="text-rose-500">Jangan tutup halaman ini.</strong></p>

    <div class="card divide-y divide-slate-100 p-0">
        <dl class="grid grid-cols-[110px_1fr] gap-x-4 gap-y-2.5 p-5 text-[13px]">
            <dt class="font-semibold text-slate-400">Aplikasi</dt>
            <dd class="font-semibold text-slate-800">{{ $data['app_name'] }} <span class="font-normal text-slate-400">· {{ $data['app_url'] }}</span></dd>

            <dt class="font-semibold text-slate-400">Perusahaan</dt>
            <dd class="text-slate-700">{{ $data['company_name'] }}</dd>

            <dt class="font-semibold text-slate-400">Database</dt>
            <dd class="text-slate-700">
                {{ ucfirst($data['db_connection']) }} · <code>{{ $data['db_database'] }}</code>
                @if (($data['db_username'] ?? null))<span class="text-slate-400">· user {{ $data["db_username"] }}</span>@endif
            </dd>

            <dt class="font-semibold text-slate-400">Admin</dt>
            <dd class="text-slate-700">{{ $data['admin_name'] }} — {{ $data['admin_email'] }}</dd>

            <dt class="font-semibold text-slate-400">Data contoh</dt>
            <dd class="text-slate-700">{{ ! empty($data['demo_data']) ? 'Ya (klien, penawaran, invoice demo)' : 'Tidak (hanya data dasar)' }}</dd>
        </dl>

        <div class="px-5 py-4">
            <p class="text-[11.5px] leading-relaxed text-slate-400">
                Yang akan dilakukan installer: menulis file <code>.env</code>, membuat seluruh tabel (migrasi),
                mengisi identitas perusahaan &amp; akun admin, membuat symlink <code>public/storage</code>,
                lalu mengunci installer agar tidak bisa dijalankan ulang.
            </p>
        </div>
    </div>

    <form method="POST" action="{{ route('install.run') }}" class="mt-6">
        @csrf
        @foreach (['db_connection', 'db_host', 'db_port', 'db_database', 'db_username', 'db_password', 'app_name', 'app_url', 'company_name', 'admin_name', 'admin_email', 'admin_password'] as $field)
            <input type="hidden" name="{{ $field }}" value="{{ $data[$field] ?? '' }}">
        @endforeach
        @if (! empty($data['demo_data']))
            <input type="hidden" name="demo_data" value="1">
        @endif

        <div class="flex items-center justify-between gap-3">
            <a href="javascript:history.back()" class="btn-ghost">← Kembali</a>
            <button type="submit" class="btn-primary !px-8 !py-3 text-[15px]">🚀 Mulai Install</button>
        </div>
    </form>
@endsection
