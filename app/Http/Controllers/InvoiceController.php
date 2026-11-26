<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Penawaran;
use App\Services\DocHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->get('q');

        $invoices = Invoice::with(['client', 'penawaran'])
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->where('number', 'like', "%{$q}%")
                ->orWhereHas('client', fn ($c) => $c->where('company', 'like', "%{$q}%"))))
            ->latest('invoice_date')
            ->paginate(10)
            ->withQueryString();

        return view('invoices.index', compact('invoices', 'q'));
    }

    public function create(Request $request)
    {
        $invoice = new Invoice([
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'tax_percent' => 11,
            'unit' => 'Lot',
        ]);
        $items = collect([['description' => '', 'qty' => 1, 'price' => '']]);

        // Prefill dari penawaran: invoice termin (arsip 048 — "Term 1 (30%)")
        if ($request->filled('penawaran')) {
            $penawaran = Penawaran::with('client')->findOrFail($request->integer('penawaran'));
            $termin = max(1, min(3, $request->integer('termin', 1)));
            $percent = $penawaran->terminPercent($termin) ?? 0;
            $roman = ['I', 'II', 'III'][$termin - 1];

            $invoice->fill([
                'client_id' => $penawaran->client_id,
                'penawaran_id' => $penawaran->id,
                'termin_no' => $termin,
                'ppn_inclusive' => $penawaran->include_ppn,
                'tax_percent' => $penawaran->include_ppn ? $penawaran->ppn_percent : 11,
            ]);

            $work = trim(preg_replace('/^BIAYA\s+PENGURUSAN\s+/i', '', $penawaran->work_title));
            $desc = sprintf(
                'Pembayaran Termin %s sebesar %d%% %s untuk %s. Dengan total nilai kontrak Rp %s (%s PPN)',
                $roman,
                $percent,
                $penawaran->perihal,
                $work !== '' ? $work : $penawaran->client->company,
                number_format($penawaran->grand_total, 0, ',', '.'),
                $penawaran->include_ppn ? 'Include' : 'Exclude',
            );
            $items = collect([[
                'description' => $desc,
                'qty' => 1,
                'price' => round($penawaran->grand_total * $percent / 100, 2),
            ]]);
        }

        return view('invoices.form', [
            'invoice' => $invoice,
            'items' => $items,
            'clients' => Client::orderBy('company')->get(),
            'penawarans' => Penawaran::with('client')->orderByDesc('date')->limit(100)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['number'] = $this->nextNumber();
        $data['created_by'] = auth()->id();

        $invoice = DB::transaction(function () use ($data, $request) {
            $totals = $this->computeTotals($request);
            $date = Carbon::parse($data['invoice_date']);
            $data['doc_number'] = DocHelper::nextDocNumber('INV', null, $date);
            $invoice = Invoice::create([...$data, ...$totals]);
            $this->syncItems($invoice, $request);
            return $invoice;
        });

        ActivityLog::log('create', 'invoices', "Membuat invoice {$invoice->number}");

        return redirect()->route('invoices.index')->with('success', "Invoice {$invoice->number} berhasil dibuat.");
    }

    public function edit(Invoice $invoice)
    {
        $invoice->load(['items', 'penawaran']);

        return view('invoices.form', [
            'invoice' => $invoice,
            'items' => $invoice->items->map(fn ($i) => ['description' => $i->description, 'qty' => $i->qty, 'price' => $i->price])->values(),
            'clients' => Client::orderBy('company')->get(),
            'penawarans' => Penawaran::with('client')->orderByDesc('date')->limit(100)->get(),
        ]);
    }

    public function update(Request $request, Invoice $invoice)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($invoice, $data, $request) {
            $totals = $this->computeTotals($request);
            $invoice->update([...$data, ...$totals]);
            $invoice->items()->delete();
            $this->syncItems($invoice, $request);
        });

        ActivityLog::log('update', 'invoices', "Memperbarui invoice {$invoice->number}");

        return redirect()->route('invoices.index')->with('success', 'Invoice berhasil diperbarui.');
    }

    public function destroy(Invoice $invoice)
    {
        ActivityLog::log('delete', 'invoices', "Menghapus invoice {$invoice->number}");
        $invoice->delete();

        return redirect()->route('invoices.index')->with('success', 'Invoice berhasil dihapus.');
    }

    /** Detail invoice = halaman cetak dokumen (dipakai link kalender/laporan) */
    public function show(Invoice $invoice)
    {
        return redirect()->route('invoices.print', $invoice);
    }

    /** Cetak dokumen Invoice resmi (format DBK) */
    public function print(Invoice $invoice)
    {
        $invoice->load(['client', 'items', 'penawaran']);

        return view('documents.invoice', ['invoice' => $invoice]);
    }

    /** Cetak Kwitansi (KWT) dari invoice */
    public function kwitansi(Invoice $invoice)
    {
        $invoice->load(['client', 'items', 'penawaran']);

        return view('documents.kwitansi', ['invoice' => $invoice]);
    }

    // ---------- helpers ----------

    private function nextNumber(): string
    {
        $year = now()->year;
        $last = Invoice::withTrashed()->where('number', 'like', "INV-{$year}-%")->latest('id')->first();
        $seq = $last ? (int) substr($last->number, -4) + 1 : 1;

        return sprintf('INV-%s-%04d', $year, $seq);
    }

    private function computeTotals(Request $request): array
    {
        $items = collect($request->input('items', []));
        $sum = (float) $items->sum(fn ($i) => (float) ($i['qty'] ?: 0) * (float) ($i['price'] ?: 0));
        $taxPercent = (float) ($request->input('tax_percent') ?: 0);
        $discount = (float) ($request->input('discount') ?: 0);

        if ($request->boolean('ppn_inclusive') && $taxPercent > 0) {
            // Harga item sudah termasuk PPN (arsip 048: 9.900.000 → DPP 8.918.919 + PPN 981.081)
            $gross = max(0.0, $sum - $discount);
            $taxAmount = round($gross * $taxPercent / (100 + $taxPercent), 2);

            return [
                'subtotal' => round($gross - $taxAmount, 2),
                'tax_percent' => $taxPercent,
                'tax_amount' => $taxAmount,
                'discount' => $discount,
                'total' => $gross,
            ];
        }

        $taxAmount = ($sum - $discount) * $taxPercent / 100;

        return [
            'subtotal' => $sum,
            'tax_percent' => $taxPercent,
            'tax_amount' => $taxAmount,
            'discount' => $discount,
            'total' => $sum - $discount + $taxAmount,
        ];
    }

    private function syncItems(Invoice $invoice, Request $request): void
    {
        foreach ($request->input('items', []) as $item) {
            if (empty($item['description'])) {
                continue;
            }
            $qty = (int) ($item['qty'] ?: 1);
            $price = (float) ($item['price'] ?: 0);
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description' => $item['description'],
                'qty' => $qty,
                'price' => $price,
                'amount' => $qty * $price,
            ]);
        }
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'penawaran_id' => ['nullable', 'exists:penawarans,id'],
            'termin_no' => ['nullable', 'integer', 'between:1,3'],
            'spk_ref' => ['nullable', 'string', 'max:100'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'ppn_inclusive' => ['nullable', 'boolean'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:' . implode(',', Invoice::STATUSES)],
            'terms' => ['nullable', 'string'],
            'unit' => ['nullable', 'string', 'max:30'],
            'payment_note' => ['nullable', 'string', 'max:191'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
        ]);
    }
}
