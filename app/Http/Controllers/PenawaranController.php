<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Penawaran;
use App\Models\PenawaranItem;
use App\Services\DocHelper;
use App\Services\PenawaranExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenawaranController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->get('q');
        $status = $request->get('status');

        $penawarans = Penawaran::with(['client', 'invoices'])
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->where('number', 'like', "%{$q}%")
                ->orWhere('work_title', 'like', "%{$q}%")
                ->orWhereHas('client', fn ($c) => $c->where('company', 'like', "%{$q}%"))))
            ->when($status && in_array($status, Penawaran::STATUSES), fn ($query) => $query->where('status', $status))
            ->latest('date')
            ->paginate(10)
            ->withQueryString();

        return view('penawarans.index', compact('penawarans', 'q', 'status'));
    }

    public function create()
    {
        $penawaran = new Penawaran([
            'date' => now()->toDateString(),
            'perihal' => 'Penawaran Jasa Pengurusan SLF',
            'doc_type_code' => 'SLF',
            'include_ppn' => true,
            'ppn_percent' => 11,
        ]);

        return view('penawarans.form', [
            'penawaran' => $penawaran,
            'clients' => Client::orderBy('company')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = auth()->id();

        $penawaran = DB::transaction(function () use ($data, $request) {
            $date = \Illuminate\Support\Carbon::parse($data['date']);
            $data['number'] = DocHelper::nextDocNumber('PNW', $data['doc_type_code'], $date);

            $totals = $this->computeTotals($request);
            $penawaran = Penawaran::create([...$data, ...$totals]);
            $this->syncItems($penawaran, $request);

            return $penawaran;
        });

        ActivityLog::log('create', 'penawarans', "Membuat penawaran {$penawaran->number}");

        return redirect()->route('penawarans.index')->with('success', "Penawaran {$penawaran->number} berhasil dibuat.");
    }

    public function show(Penawaran $penawaran)
    {
        return redirect()->route('penawarans.print', $penawaran);
    }

    public function edit(Penawaran $penawaran)
    {
        $penawaran->load('items');

        return view('penawarans.form', [
            'penawaran' => $penawaran,
            'clients' => Client::orderBy('company')->get(),
        ]);
    }

    public function update(Request $request, Penawaran $penawaran)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($penawaran, $data, $request) {
            $totals = $this->computeTotals($request);
            $penawaran->update([...$data, ...$totals]);
            $penawaran->items()->delete();
            $this->syncItems($penawaran, $request);
        });

        ActivityLog::log('update', 'penawarans', "Memperbarui penawaran {$penawaran->number}");

        return redirect()->route('penawarans.index')->with('success', 'Penawaran berhasil diperbarui.');
    }

    public function destroy(Penawaran $penawaran)
    {
        ActivityLog::log('delete', 'penawarans', "Menghapus penawaran {$penawaran->number}");
        $penawaran->delete();

        return redirect()->route('penawarans.index')->with('success', 'Penawaran berhasil dihapus.');
    }

    /** Cetak dokumen: Surat PNW + Lampiran RAB + Rekapitulasi */
    public function print(Penawaran $penawaran)
    {
        $penawaran->load(['client', 'items']);

        return view('documents.penawaran', ['p' => $penawaran]);
    }

    /** Export dokumen ke Excel (.xlsx) meniru arsip DBK (PNW + BOQ + REKAP) */
    public function export(Penawaran $penawaran)
    {
        ActivityLog::log('export', 'penawarans', "Export Excel penawaran {$penawaran->number}");

        $content = app(PenawaranExport::class)->build($penawaran);
        $name = str_replace('/', '.', $penawaran->number) . '_' . str_replace(' ', '_', trim(preg_replace('/[^A-Za-z0-9 \-]/', '', $penawaran->client->company))) . '.xlsx';

        return response()->streamDownload(fn () => print $content, trim($name), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    // ---------- helpers ----------

    private function computeTotals(Request $request): array
    {
        $totalA = 0;
        $totalB = 0;

        foreach ((array) $request->input('items', []) as $item) {
            if (empty($item['description'])) {
                continue;
            }
            $amount = (float) ($item['volume'] ?: 0) * (float) ($item['mm'] ?: 1) * (float) ($item['price'] ?: 0);
            if (($item['section'] ?? 'A') === 'A') {
                $totalA += $amount;
            } else {
                $totalB += $amount;
            }
        }

        $total = $totalA + $totalB;
        $includePpn = $request->boolean('include_ppn');
        $ppnPercent = (float) ($request->input('ppn_percent') ?: 0);
        $ppnAmount = $includePpn ? $total * $ppnPercent / 100 : 0;

        return [
            'total_a' => $totalA,
            'total_b' => $totalB,
            'total' => $total,
            'ppn_amount' => $ppnAmount,
            'grand_total' => $total + $ppnAmount,
        ];
    }

    private function syncItems(Penawaran $penawaran, Request $request): void
    {
        $sort = 0;
        foreach ((array) $request->input('items', []) as $item) {
            if (empty($item['description'])) {
                continue;
            }
            $volume = (float) ($item['volume'] ?: 1);
            $mm = (float) ($item['mm'] ?: 1);
            $price = (float) ($item['price'] ?: 0);

            PenawaranItem::create([
                'penawaran_id' => $penawaran->id,
                'section' => ($item['section'] ?? 'A') === 'B' ? 'B' : 'A',
                'group_label' => $item['group_label'] ?: null,
                'description' => $item['description'],
                'volume' => $volume,
                'unit' => $item['unit'] ?: 'org',
                'education' => $item['education'] ?? null ?: null,
                'experience' => $item['experience'] ?? null ?: null,
                'mm' => $mm,
                'price' => $price,
                'amount' => $volume * $mm * $price,
                'sort_order' => $sort++,
            ]);
        }
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'date' => ['required', 'date'],
            'doc_type_code' => ['required', 'string', 'max:10'],
            'perihal' => ['required', 'string', 'max:191'],
            'work_title' => ['required', 'string', 'max:191'],
            'intro' => ['nullable', 'string'],
            'process_steps' => ['nullable', 'string'],
            'section_a_label' => ['nullable', 'string', 'max:191'],
            'section_b_label' => ['nullable', 'string', 'max:191'],
            'include_ppn' => ['nullable', 'boolean'],
            'include_pph' => ['nullable', 'boolean'],
            'ppn_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'termin1' => ['required', 'integer', 'between:0,100'],
            'termin2' => ['required', 'integer', 'between:0,100'],
            'termin3' => ['required', 'integer', 'between:0,100'],
            'termin_notes' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'tax_note' => ['nullable', 'string', 'max:191'],
            'rounded_total' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:' . implode(',', Penawaran::STATUSES)],
            'items' => ['required', 'array', 'min:1'],
            'items.*.section' => ['required', 'in:A,B'],
            'items.*.group_label' => ['nullable', 'string', 'max:191'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.volume' => ['required', 'numeric', 'min:0'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.education' => ['nullable', 'string', 'max:100'],
            'items.*.experience' => ['nullable', 'string', 'max:100'],
            'items.*.mm' => ['required', 'numeric', 'min:0'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
        ]);
    }
}
