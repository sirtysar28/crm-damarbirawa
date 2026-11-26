@extends('layouts.app')
@section('title', $penawaran->exists ? 'Edit Penawaran' : 'Buat Penawaran')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="animate-fade-up">
        <a href="{{ route('penawarans.index') }}" class="mb-3 inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-slate-800">← Kembali</a>
        <h1 class="font-display text-2xl font-extrabold text-slate-900">{{ $penawaran->exists ? 'Edit ' . $penawaran->number : 'Buat Penawaran Baru' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Nomor dokumen otomatis: <span class="font-mono text-xs">{seq}/DBK/PNW/{KODE}/{ROMAWI}/{TAHUN}</span></p>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-600 animate-fade-in">
            <ul class="space-y-0.5">@foreach ($errors->all() as $e)<li>• {{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $penawaran->exists ? route('penawarans.update', $penawaran) : route('penawarans.store') }}" class="space-y-5">
        @csrf
        @if ($penawaran->exists) @method('PUT') @endif

        {{-- Meta --}}
        <div class="card grid grid-cols-1 gap-5 p-6 sm:grid-cols-2">
            <div>
                <label class="label" for="client_id">Klien *</label>
                <select class="input" id="client_id" name="client_id" required>
                    <option value="">— Pilih klien —</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}" {{ (string) old('client_id', $penawaran->client_id) === (string) $client->id ? 'selected' : '' }}>{{ $client->company }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="date">Tanggal Surat *</label>
                <input class="input" type="date" id="date" name="date" value="{{ old('date', $penawaran->date?->format('Y-m-d')) }}" required>
            </div>
            <div>
                <label class="label" for="perihal">Perihal *</label>
                <input class="input" type="text" id="perihal" name="perihal" value="{{ old('perihal', $penawaran->perihal) }}" placeholder="Penawaran Jasa Pengurusan SLF" required>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="label" for="doc_type_code">Kode</label>
                    <input class="input uppercase" type="text" id="doc_type_code" name="doc_type_code" value="{{ old('doc_type_code', $penawaran->doc_type_code) }}" placeholder="SLF" required>
                </div>
                <div class="col-span-2">
                    <label class="label" for="status">Status *</label>
                    <select class="input" id="status" name="status">
                        @foreach (\App\Models\Penawaran::STATUSES as $s)
                            <option value="{{ $s }}" {{ old('status', $penawaran->status ?? 'draft') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="work_title">Judul Pekerjaan (header RAB &amp; Rekap) *</label>
                <input class="input" type="text" id="work_title" name="work_title" value="{{ old('work_title', $penawaran->work_title) }}" placeholder="BIAYA PENGURUSAN (SLF) …" required>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="intro">Paragraf Pembuka Surat</label>
                <textarea class="input" id="intro" name="intro" rows="2">{{ old('intro', $penawaran->intro) }}</textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="process_steps">Tahapan Proses Pekerjaan <span class="normal-case text-slate-400">(satu tahap per baris)</span></label>
                <textarea class="input" id="process_steps" name="process_steps" rows="4">{{ old('process_steps', $penawaran->process_steps) }}</textarea>
            </div>
            <div>
                <label class="label" for="section_a_label">Label Seksi A (RAB)</label>
                <input class="input" type="text" id="section_a_label" name="section_a_label" value="{{ old('section_a_label', $penawaran->section_a_label) }}" placeholder="BIAYA LANGSUNG PERSONIL">
            </div>
            <div>
                <label class="label" for="section_b_label">Label Seksi B (RAB)</label>
                <input class="input" type="text" id="section_b_label" name="section_b_label" value="{{ old('section_b_label', $penawaran->section_b_label) }}" placeholder="BIAYA OPERASIONAL">
            </div>
        </div>

        {{-- RAB items --}}
        <div class="card p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-display text-sm font-bold text-slate-900">Rincian Anggaran (RAB)</h2>
                <div class="flex gap-2">
                    <button type="button" id="add-item-a" class="btn-ghost !py-1.5 text-xs">+ Personil (A)</button>
                    <button type="button" id="add-item-b" class="btn-ghost !py-1.5 text-xs">+ Operasional (B)</button>
                </div>
            </div>

            <div id="items-container" class="space-y-2.5">
                @php
                    $oldItems = old('items');
                    $existing = $oldItems !== null ? collect($oldItems) : ($penawaran->exists ? $penawaran->items : collect([]));
                @endphp
                @forelse ($existing as $item)
                    @include('penawarans.partials.item-row', ['item' => $item, 'index' => $loop->index])
                @empty
                    @include('penawarans.partials.item-row', ['item' => ['section' => 'A', 'group_label' => 'BEBAN BIAYA TENAGA AHLI', 'description' => '', 'volume' => 1, 'unit' => 'org', 'mm' => 4, 'price' => ''], 'index' => 0])
                @endforelse
            </div>

            <template id="item-template-a">
                @include('penawarans.partials.item-row', ['item' => ['section' => 'A', 'group_label' => 'BEBAN BIAYA TENAGA AHLI', 'description' => '', 'volume' => 1, 'unit' => 'org', 'mm' => 4, 'price' => ''], 'index' => '__i__'])
            </template>
            <template id="item-template-b">
                @include('penawarans.partials.item-row', ['item' => ['section' => 'B', 'group_label' => 'BEBAN BIAYA OPERASIONAL', 'description' => '', 'volume' => 1, 'unit' => 'lot', 'mm' => 1, 'price' => ''], 'index' => '__i__'])
            </template>

            {{-- Ringkasan live --}}
            <div class="mt-5 grid grid-cols-2 gap-3 rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200 sm:grid-cols-4">
                <div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total A (Personil)</p><p id="sum-a" class="mt-0.5 font-display text-base font-bold text-slate-900">Rp 0</p></div>
                <div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total B (Operasional)</p><p id="sum-b" class="mt-0.5 font-display text-base font-bold text-slate-900">Rp 0</p></div>
                <div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">PPN</p><p id="sum-ppn" class="mt-0.5 font-display text-base font-bold text-slate-900">Rp 0</p></div>
                <div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Grand Total</p><p id="sum-total" class="mt-0.5 font-display text-lg font-extrabold text-brand-600">Rp 0</p></div>
            </div>
        </div>

        {{-- Pajak, termin, catatan --}}
        <div class="card grid grid-cols-1 gap-5 p-6 sm:grid-cols-3">
            <div>
                <label class="label">PPN</label>
                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-white p-3">
                    <input type="hidden" name="include_ppn" value="0">
                    <input type="checkbox" name="include_ppn" id="include_ppn" value="1" class="h-4 w-4 accent-brand-600" {{ old('include_ppn', $penawaran->include_ppn ?? true) ? 'checked' : '' }}>
                    <span class="text-sm font-medium text-slate-700">Tampilkan PPN di Grand Total</span>
                </label>
            </div>
            <div>
                <label class="label">PPh</label>
                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-white p-3">
                    <input type="hidden" name="include_pph" value="0">
                    <input type="checkbox" name="include_pph" id="include_pph" value="1" class="h-4 w-4 accent-brand-600" {{ old('include_pph', $penawaran->include_pph ?? false) ? 'checked' : '' }}>
                    <span class="text-sm font-medium text-slate-700">Harga Sudah Termasuk PPh</span>
                </label>
            </div>
            <div>
                <label class="label" for="ppn_percent">Tarif PPN (%)</label>
                <input class="input" type="number" id="ppn_percent" name="ppn_percent" min="0" max="100" step="0.01" value="{{ old('ppn_percent', $penawaran->ppn_percent ?? 11) }}">
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="tax_note">Kalimat Catatan Pajak <span class="normal-case text-slate-400">(kosongkan = otomatis dari flag PPh/PPN)</span></label>
                <input class="input" type="text" id="tax_note" name="tax_note" value="{{ old('tax_note', $penawaran->tax_note) }}" placeholder="mis. Biaya penawaran sudah termasuk PPh dan belum termasuk PPN 11%">
            </div>
            <div>
                <label class="label" for="rounded_total">Dibulatkan (Rp) <span class="normal-case text-slate-400">(opsional)</span></label>
                <input class="input" type="number" id="rounded_total" name="rounded_total" min="0" step="1000" value="{{ old('rounded_total', $penawaran->rounded_total) }}" placeholder="baris DIBULATKAN di rekap">
            </div>
            <div class="sm:col-span-3">
                <label class="label" for="termin_notes">Teks Termin Kustom <span class="normal-case text-slate-400">(3 baris — Tahap/Termin I–III; kosongkan = default)</span></label>
                <textarea class="input" id="termin_notes" name="termin_notes" rows="3">{{ old('termin_notes', $penawaran->termin_notes) }}</textarea>
            </div>
            <div>
                <label class="label" for="notes">Catatan Rekap</label>
                <input class="input" type="text" id="notes" name="notes" value="{{ old('notes', $penawaran->notes) }}" placeholder="opsional">
            </div>
            <div>
                <label class="label" for="termin1">Termin I (%)</label>
                <input class="input" type="number" id="termin1" name="termin1" min="0" max="100" value="{{ old('termin1', $penawaran->termin1 ?? 30) }}" required>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label" for="termin2">Termin II (%)</label>
                    <input class="input" type="number" id="termin2" name="termin2" min="0" max="100" value="{{ old('termin2', $penawaran->termin2 ?? 40) }}" required>
                </div>
                <div>
                    <label class="label" for="termin3">Termin III (%)</label>
                    <input class="input" type="number" id="termin3" name="termin3" min="0" max="100" value="{{ old('termin3', $penawaran->termin3 ?? 30) }}" required>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('penawarans.index') }}" class="btn-ghost">Batal</a>
            <button type="submit" class="btn-primary">{{ $penawaran->exists ? 'Simpan Perubahan' : 'Buat Penawaran' }}</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('items-container');
    if (!container) return;

    const renumber = () => container.querySelectorAll('.item-row .row-num').forEach((n, i) => (n.textContent = i + 1));
    const fmt = (v) => 'Rp ' + Number(v).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    const itemAmount = (row) => {
        const vol = parseFloat(row.querySelector('.i-vol').value) || 0;
        const mm = parseFloat(row.querySelector('.i-mm').value) || 0;
        const price = parseFloat(row.querySelector('.i-price').value) || 0;
        return vol * mm * price;
    };

    const compute = () => {
        let a = 0, b = 0;
        container.querySelectorAll('.item-row').forEach((row) => {
            const amt = itemAmount(row);
            row.querySelector('.i-amount').textContent = fmt(amt);
            if (row.querySelector('.i-section').value === 'A') a += amt; else b += amt;
        });
        const ppnOn = document.getElementById('include_ppn')?.checked;
        const pct = parseFloat(document.getElementById('ppn_percent')?.value) || 0;
        const ppn = ppnOn ? (a + b) * pct / 100 : 0;
        const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = fmt(v); };
        set('sum-a', a); set('sum-b', b); set('sum-ppn', ppn); set('sum-total', a + b + ppn);
    };

    container.addEventListener('input', compute);
    document.getElementById('include_ppn')?.addEventListener('change', compute);
    document.getElementById('ppn_percent')?.addEventListener('input', compute);

    container.addEventListener('click', (e) => {
        if (e.target.closest('.remove-item')) {
            if (container.querySelectorAll('.item-row').length > 1) e.target.closest('.item-row').remove();
            renumber(); compute();
        }
    });

    const addFromTemplate = (tplId) => {
        const tpl = document.getElementById(tplId);
        const html = tpl.innerHTML.replaceAll('__i__', Date.now() + Math.random().toString(36).slice(2, 6));
        container.insertAdjacentHTML('beforeend', html);
        renumber(); compute();
    };
    document.getElementById('add-item-a')?.addEventListener('click', () => addFromTemplate('item-template-a'));
    document.getElementById('add-item-b')?.addEventListener('click', () => addFromTemplate('item-template-b'));

    renumber(); compute();
});
</script>
@endsection
