@extends('install.layout', ['step' => 2, 'title' => 'Database'])

@section('content')
    <h2 class="font-display text-xl font-extrabold text-slate-900">Langkah 2 — Database MySQL</h2>
    <p class="mb-6 mt-1 text-sm text-slate-500">
        Buat database dulu di cPanel → <strong class="text-slate-700">MySQL® Databases</strong>
        (buat database + user, lalu <em>Add User To Database</em> dengan hak akses ALL).
    </p>

    <form method="POST" action="{{ route('install.database.post') }}" id="db-form" class="card space-y-4 p-6">
        @csrf
        <input type="hidden" name="db_connection" value="mysql">

        <div>
            <label class="label" for="db_host">Database Host</label>
            <input class="input" type="text" id="db_host" name="db_host" value="{{ old('db_host', 'localhost') }}" required>
            <p class="mt-1 text-[11px] text-slate-400">Umumnya <code>localhost</code> atau <code>127.0.0.1</code></p>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="label" for="db_port">Port</label>
                <input class="input" type="number" id="db_port" name="db_port" value="{{ old('db_port', 3306) }}" required>
            </div>
            <div>
                <label class="label" for="db_database">Nama Database</label>
                <input class="input" type="text" id="db_database" name="db_database" value="{{ old('db_database') }}" placeholder="cpaneluser_crm" required>
            </div>
        </div>

        <div>
            <label class="label" for="db_username">Username Database</label>
            <input class="input" type="text" id="db_username" name="db_username" value="{{ old('db_username') }}" placeholder="cpaneluser_crm" required>
        </div>

        <div>
            <label class="label" for="db_password">Password Database</label>
            <input class="input" type="password" id="db_password" name="db_password" value="{{ old('db_password') }}" placeholder="••••••••" autocomplete="new-password">
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-slate-200 pt-4">
            <button type="button" id="btn-test-db" class="btn-ghost">🔌 Test Koneksi</button>
            <button type="submit" class="btn-primary">Lanjut ke Aplikasi &amp; Admin →</button>
        </div>
    </form>

    {{-- hasil test koneksi --}}
    <div id="db-test-result" class="mt-4 hidden rounded-xl border px-4 py-3 text-[13px] font-medium"></div>

    <p class="mt-4 text-[11px] text-slate-400">
        Data ini hanya dikirim ke langkah berikutnya &amp; ditulis ke file <code>.env</code> milik Anda sendiri — tidak dikirim ke mana pun.
    </p>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('btn-test-db');
        const box = document.getElementById('db-test-result');

        btn.addEventListener('click', async () => {
            const f = document.getElementById('db-form');
            const fields = ['db_host', 'db_port', 'db_database', 'db_username', 'db_password'];
            const body = { db_connection: 'mysql' };
            fields.forEach((n) => body[n] = f.elements[n].value);

            btn.classList.add('btn-loading');
            btn.disabled = true;
            box.classList.add('hidden');

            try {
                const res = await fetch('{{ route('install.test-db') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(body),
                });
                const data = await res.json();

                box.classList.remove('hidden');
                if (data.ok) {
                    box.className = 'mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-700';
                } else {
                    box.className = 'mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-[13px] font-medium text-rose-600';
                }
                box.textContent = data.message;
            } catch (e) {
                box.classList.remove('hidden');
                box.className = 'mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-[13px] font-medium text-rose-600';
                box.textContent = 'Permintaan gagal: ' + e.message;
            } finally {
                btn.classList.remove('btn-loading');
                btn.disabled = false;
            }
        });
    });
</script>
@endpush
