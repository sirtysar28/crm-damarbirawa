@extends('layouts.app')
@section('title', $invoice->exists ? 'Edit Invoice' : 'Buat Invoice')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="animate-fade-up">
        <a href="{{ route('invoices.index') }}" class="mb-3 inline-flex items-center gap-1 text-xs font-medium text-slate-500 transition hover:text-slate-600">← Kembali</a>
        <h1 class="font-display text-2xl font-extrabold text-slate-900">
            {{ $invoice->exists ? 'Edit ' . $invoice->number : 'Buat Invoice Baru' }}
        </h1>
        @if ($invoice->terminLabel())
            <p class="mt-1 text-sm text-brand-600 font-medium">Invoice {{ $invoice->terminLabel() }} dari {{ $invoice->penawaran?->number }}</p>
        @endif
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-600 animate-fade-in">
            <ul class="space-y-0.5">@foreach ($errors->all() as $e)<li>• {{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $invoice->exists ? route('invoices.update', $invoice) : route('invoices.store') }}"
          class="space-y-5 animate-fade-up" style="animation-delay: 0.08s">
        @csrf
        @if ($invoice->exists) @method('PUT') @endif

        {{-- Meta --}}
        <div class="card grid grid-cols-1 gap-5 p-6 sm:grid-cols-3">
            <div class="sm:col-span-1">
                <label class="label" for="client_id">Klien *</label>
                <select class="input" id="client_id" name="client_id" required>
                    <option value="">— Pilih klien —</option>
                    @foreach ($clients as $client)
                        <option value="{{ $client->id }}" {{ (string) old('client_id', $invoice->client_id) === (string) $client->id ? 'selected' : '' }}>{{ $client->company }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="invoice_date">Tanggal Invoice *</label>
                <input class="input" type="date" id="invoice_date" name="invoice_date" value="{{ old('invoice_date', $invoice->invoice_date?->format('Y-m-d')) }}" required>
            </div>
            <div>
                <label class="label" for="due_date">Jatuh Tempo *</label>
                <input class="input" type="date" id="due_date" name="due_date" value="{{ old('due_date', $invoice->due_date?->format('Y-m-d')) }}" required>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="penawaran_id">Penawaran Terkait <span class="normal-case text-slate-400">(opsional — invoice termin)</span></label>
                <select class="input" id="penawaran_id" name="penawaran_id">
                    <option value="">— Tanpa penawaran —</option>
                    @foreach ($penawarans as $pen)
                        <option value="{{ $pen->id }}" data-termin1="{{ $pen->termin1 }}" data-termin2="{{ $pen->termin2 }}" data-termin3="{{ $pen->termin3 }}"
                                data-grand="{{ $pen->grand_total }}" data-perihal="{{ $pen->perihal }}" data-work="{{ $pen->work_title }}" data-client="{{ $pen->client_id }}"
                                {{ (string) old('penawaran_id', $invoice->penawaran_id) === (string) $pen->id ? 'selected' : '' }}>
                            {{ $pen->number }} — {{ $pen->client?->company }} (Rp {{ number_format($pen->grand_total, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="termin_no">Termin ke-</label>
                <select class="input" id="termin_no" name="termin_no">
                    <option value="">—</option>
                    <option value="1" {{ old('termin_no', $invoice->termin_no) == 1 ? 'selected' : '' }}>I</option>
                    <option value="2" {{ old('termin_no', $invoice->termin_no) == 2 ? 'selected' : '' }}>II</option>
                    <option value="3" {{ old('termin_no', $invoice->termin_no) == 3 ? 'selected' : '' }}>III</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="spk_ref">Referensi No. SPK <span class="normal-case text-slate-400">(mis. 023/SPK/SONCI/VIII/2026)</span></label>
                <input class="input" type="text" id="spk_ref" name="spk_ref" value="{{ old('spk_ref', $invoice->spk_ref) }}" placeholder="Berdasarkan No. SPK: …">
            </div>
            <div>
                <label class="label">Mode PPN</label>
                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-white p-3">
                    <input type="hidden" name="ppn_inclusive" value="0">
                    <input type="checkbox" name="ppn_inclusive" id="ppn_inclusive" value="1" class="h-4 w-4 accent-brand-600" {{ old('ppn_inclusive', $invoice->ppn_inclusive) ? 'checked' : '' }}>
                    <span class="text-sm font-medium text-slate-700">Harga sudah termasuk PPN</span>
                </label>
            </div>
        </div>

        {{-- Items --}}
        <div class="card p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-display text-sm font-bold text-slate-900">Item Tagihan</h2>
                <div class="flex items-center gap-2">
                    <button type="button" id="autofill-termin" class="btn-ghost !py-1.5 text-xs hidden">Isi Otomatis dari Termin</button>
                    <button type="button" id="add-item" class="btn-ghost !py-1.5 text-xs">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        Tambah Baris
                    </button>
                </div>
            </div>

            <div id="items-container" class="space-y-3">
                @foreach ($items as $i => $item)
                    <div class="item-row grid grid-cols-2 gap-2 lg:grid-cols-12 lg:items-center">
                        <span class="row-num col-span-2 lg:col-span-1 hidden lg:block text-center text-xs font-bold text-slate-600"></span>
                        <input class="input col-span-2 lg:col-span-6 !py-2" type="text" name="items[{{ $i }}][description]" placeholder="Deskripsi layanan / produk" value="{{ $item['description'] }}">
                        <input class="input item-qty col-span-1 lg:col-span-2 !py-2" type="number" name="items[{{ $i }}][qty]" min="1" value="{{ $item['qty'] ?? 1 }}">
                        <input class="input item-price col-span-1 lg:col-span-2 !py-2" type="number" name="items[{{ $i }}][price]" min="0" step="0.01" placeholder="Harga" value="{{ $item['price'] }}">
                        <button type="button" class="remove-item col-span-2 lg:col-span-1 flex justify-center rounded-lg p-2 text-slate-600 transition hover:bg-rose-500/10 hover:text-rose-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18 18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                @endforeach
            </div>

            {{-- Template for new rows --}}
            <template id="item-template">
                <div class="item-row grid grid-cols-12 items-center gap-2 animate-fade-in">
                    <span class="row-num col-span-2 lg:col-span-1 hidden lg:block text-center text-xs font-bold text-slate-600"></span>
                    <input class="input col-span-2 lg:col-span-6 !py-2" type="text" name="items[][description]" placeholder="Deskripsi layanan / produk">
                    <input class="input item-qty col-span-1 lg:col-span-2 !py-2" type="number" name="items[][qty]" min="1" value="1">
                    <input class="input item-price col-span-1 lg:col-span-2 !py-2" type="number" name="items[][price]" min="0" step="0.01" placeholder="Harga">
                    <button type="button" class="remove-item col-span-2 lg:col-span-1 flex justify-center rounded-lg p-2 text-slate-600 transition hover:bg-rose-500/10 hover:text-rose-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </template>
        </div>

        {{-- Totals & status --}}
        <div class="card grid grid-cols-1 gap-6 p-6 sm:grid-cols-2">
            <div class="space-y-5">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="label" for="tax_percent">Pajak (%)</label>
                        <input class="input" type="number" id="tax_percent" name="tax_percent" min="0" max="100" step="0.01" value="{{ old('tax_percent', $invoice->tax_percent) }}">
                    </div>
                    <div>
                        <label class="label" for="discount">Diskon (Rp)</label>
                        <input class="input" type="number" id="discount" name="discount" min="0" step="0.01" value="{{ old('discount', $invoice->discount) }}">
                    </div>
                </div>
                <div>
                    <label class="label" for="status">Status *</label>
                    <select class="input" id="status" name="status">
                        @foreach (\App\Models\Invoice::STATUSES as $s)
                            <option value="{{ $s }}" {{ old('status', $invoice->status ?? 'draft') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="terms">Syarat &amp; Ketentuan</label>
                    <textarea class="input" id="terms" name="terms" rows="2">{{ old('terms', $invoice->terms) }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="label" for="unit">Satuan Item (untuk dokumen)</label>
                        <input class="input" type="text" id="unit" name="unit" value="{{ old('unit', $invoice->unit) }}" placeholder="Lot / Org / Set">
                    </div>
                    <div>
                        <label class="label" for="payment_note">Catatan Pembayaran</label>
                        <input class="input" type="text" id="payment_note" name="payment_note" value="{{ old('payment_note', $invoice->payment_note) }}" placeholder="mis. note tambahan">
                    </div>
                </div>
            </div>

            <div class="flex flex-col justify-center space-y-3 rounded-2xl bg-slate-50 p-5 ring-1 ring-white/[0.05]">
                <div class="flex justify-between text-sm"><span class="text-slate-500">Subtotal / DPP</span><span id="sum-subtotal" class="font-semibold text-slate-700">Rp 0</span></div>
                <div class="flex justify-between text-sm"><span class="text-slate-500">Pajak</span><span id="sum-tax" class="font-semibold text-slate-700">Rp 0</span></div>
                <div class="flex justify-between text-sm"><span class="text-slate-500">Diskon</span><span class="font-semibold text-rose-600">− Rp {{ number_format(old('discount', $invoice->discount), 0, ',', '.') }}</span></div>
                <div class="border-t border-slate-200 pt-3">
                    <div class="flex items-baseline justify-between">
                        <span class="font-display text-sm font-bold text-slate-900">Total</span>
                        <span id="sum-total" class="font-display text-2xl font-extrabold text-brand-600">Rp 0</span>
                    </div>
                    <p id="ppn-mode-hint" class="mt-2 text-[10px] leading-snug text-slate-400"></p>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('invoices.index') }}" class="btn-ghost">Batal</a>
            <button type="submit" class="btn-primary">{{ $invoice->exists ? 'Simpan Perubahan' : 'Buat Invoice' }}</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('items-container');
    const ppnToggle = document.getElementById('ppn_inclusive');
    const taxInput = document.getElementById('tax_percent');
    const discountInput = document.getElementById('discount');
    const penawaranSelect = document.getElementById('penawaran_id');
    const terminSelect = document.getElementById('termin_no');
    const autofillBtn = document.getElementById('autofill-termin');
    const fmt = (v) => 'Rp ' + Number(v).toLocaleString('id-ID', { maximumFractionDigits: 0 });

    const renumber = () => container.querySelectorAll('.item-row .row-num').forEach((n, i) => (n.textContent = i + 1));

    const compute = () => {
        let sum = 0;
        container.querySelectorAll('.item-row').forEach((row) => {
            const qty = parseFloat(row.querySelector('.item-qty')?.value) || 0;
            const price = parseFloat(row.querySelector('.item-price')?.value) || 0;
            sum += qty * price;
        });
        const pct = parseFloat(taxInput?.value) || 0;
        const disc = parseFloat(discountInput?.value) || 0;
        const gross = Math.max(0, sum - disc);
        let dpp = gross, tax = 0;
        if (ppnToggle?.checked && pct > 0) {
            tax = gross * pct / (100 + pct);
            dpp = gross - tax;
        } else {
            dpp = gross;
            tax = gross * pct / 100;
        }
        const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = fmt(v); };
        set('sum-subtotal', dpp); set('sum-tax', tax); set('sum-total', dpp + tax);
        const hint = document.getElementById('ppn-mode-hint');
        if (hint) hint.textContent = ppnToggle?.checked && pct > 0
            ? 'PPN inklusif: harga item sudah termasuk pajak → DPP dihitung mundur (nilai / 1.' + String(pct).padStart(2, '0') + ')'
            : 'PPN eksklusif: pajak ditambahkan di atas harga item.';
    };

    container.addEventListener('input', compute);
    [ppnToggle, taxInput, discountInput].forEach((el) => el?.addEventListener('input', compute));

    container.addEventListener('click', (e) => {
        if (e.target.closest('.remove-item')) {
            if (container.querySelectorAll('.item-row').length > 1) e.target.closest('.item-row').remove();
            renumber(); compute();
        }
    });

    document.getElementById('add-item')?.addEventListener('click', () => {
        const html = document.getElementById('item-template').innerHTML;
        container.insertAdjacentHTML('beforeend', html);
        renumber(); compute();
    });

    // ---- Auto-isi deskripsi & nilai dari penawaran + termin (workflow arsip 048) ----
    const selectedPenawaran = () => penawaranSelect?.selectedOptions[0]?.dataset.grand ? penawaranSelect.selectedOptions[0].dataset : null;

    const updateAutofillVisibility = () => {
        const has = selectedPenawaran() && terminSelect?.value;
        autofillBtn?.classList.toggle('hidden', !has);
    };
    penawaranSelect?.addEventListener('change', () => {
        updateAutofillVisibility();
        const data = selectedPenawaran();
        if (data && !terminSelect.value) terminSelect.value = '1';
        updateAutofillVisibility();
    });
    terminSelect?.addEventListener('change', updateAutofillVisibility);

    autofillBtn?.addEventListener('click', () => {
        const data = selectedPenawaran();
        if (!data || !terminSelect.value) return;
        const termin = parseInt(terminSelect.value, 10);
        const percent = parseInt(data['termin' + termin], 10) || 0;
        const grand = parseFloat(data.grand) || 0;
        const roman = ['I', 'II', 'III'][termin - 1];
        const work = (data.work || '').replace(/^BIAYA\s+PENGURUSAN\s+/i, '');
        const desc = `Pembayaran Termin ${roman} sebesar ${percent}% ${data.perihal} untuk ${work}. Dengan total nilai kontrak Rp ${grand.toLocaleString('id-ID', { maximumFractionDigits: 0 })}`;
        const first = container.querySelector('.item-row');
        if (first) {
            first.querySelector('[name$="[description]"]').value = desc;
            first.querySelector('.item-price').value = Math.round(grand * percent / 100);
        }
        if (data.client) document.getElementById('client_id').value = data.client;
        compute();
    });

    updateAutofillVisibility();
    renumber(); compute();
});
</script>
@endsection
