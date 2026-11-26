<?php

namespace App\Services;

use App\Models\Penawaran;
use App\Models\Setting;

/**
 * Export penawaran ke Excel .xlsx meniru layout arsip DBK
 * (sample: 073.DBK.PNW.SLF.VI.2026_RSUD Ciracas.xlsx):
 *
 *   Sheet "PNW"   — Surat Penawaran (nomor, perihal, nilai, terbilang, tahapan)
 *   Sheet "BOQ"   — RAB rinci seksi A & B (+ kolom kualifikasi bila ada)
 *   Sheet "REKAP" — Rekapitulasi harga (A/B, PPN, grand total, catatan, ttd)
 */
class PenawaranExport
{
    public function build(Penawaran $p): string
    {
        $p->loadMissing(['client', 'items']);
        $settings = Setting::allSettings();
        $company = $settings['company_name'] ?? 'PT. DAMAR BIRAWA KARYA';
        $city = $settings['company_city'] ?? 'Tangerang';
        $signer = $settings['signature_name'] ?? ($settings['director_name'] ?? 'Hendro Permana');
        $signerTitle = $settings['signature_title'] ?? 'Direktur';

        $nilai = (float) ($p->rounded_total ?: $p->grand_total);
        $terbilang = DocHelper::terbilang($nilai);
        $tanggal = $p->date->translatedFormat('d F Y');

        $x = new XlsxWriter();

        // ================= SHEET 1: PNW (surat) =================
        $s = $x->sheet('PNW');
        $s->width('A', 2)->width('B', 5)->width('C', 44)->width('D', 18)->width('E', 10)->width('F', 16)->width('G', 26);
        $s->cell('G6', "{$city}, {$tanggal}", 'bold');
        $s->cell('A7', 'Nomor')->cell('B7', ':')->cell('C7', $p->number, 'bold');
        $s->cell('A8', 'Perihal')->cell('B8', ':')->cell('C8', $p->perihal);
        $s->cell('G7', 'Kepada Yth', 'bold');
        $s->cell('G8', $p->client->contact_person ?: 'Pimpinan dan Pengelola');
        $s->cell('G9', $p->client->company, 'bold');
        $s->cell('G10', trim(($p->client->address ?? '') . ($p->client->city ? ', ' . $p->client->city : ''), ', ') ?: 'Ditempat.');

        $s->cell('A13', 'Dengan Hormat,');
        $s->cell('A14', $p->intro ?: 'Sehubungan dengan akan diprosesnya perizinan sebagaimana perihal di atas,');
        $s->cell('A15', 'Dengan ini kami mengajukan penawaran jasa dengan rincian sebagai berikut :');

        $s->cell('B17', '1', 'bordCenter');
        $s->cell('C17', $p->work_title, 'bordWrap');
        $s->merge('D17:E17');
        $s->cell('D17', null, 'bord');
        $s->cell('E17', null, 'bord');
        $s->cell('F17', $nilai, 'moneyBold');
        $s->cell('C18', '(rincian Biaya terlampir)', 'small');
        $s->merge('C18:F18');
        $s->cell('C19', 'Terbilang : "' . $terbilang . '"', 'italic');
        $s->merge('C19:F19');

        $s->cell('B21', '2', 'bordCenter');
        $s->cell('C21', 'Tahapan Proses Pekerjaan, antara lain :', 'bordWrap');
        $s->merge('C21:F21');
        $r = 22;
        foreach (array_filter(array_map('trim', explode("\n", (string) $p->process_steps))) as $step) {
            $s->cell("C{$r}", '● ' . $step, 'bordWrap');
            $s->merge("C{$r}:F{$r}");
            $r++;
        }

        $r += 2;
        $s->cell("A{$r}", 'Demikian penawaran ini kami ajukan, besar harapan kami untuk dapat bekerja sama dengan Bapak/Ibu.');
        $s->cell("A" . ($r + 1), 'Atas perhatian dan kerja samanya kami ucapkan terima kasih.');

        $sig = $r + 3;
        $s->cell("E{$sig}", 'Hormat Kami,');
        $s->cell('E' . ($sig + 1), $company, 'bold');
        $s->cell('E' . ($sig + 6), $signer, 'bold');
        $s->cell('E' . ($sig + 7), $signerTitle);

        // ================= SHEET 2: BOQ (RAB rinci) =================
        $items = $p->items->sortBy('sort_order');
        $hasQual = $items->contains(fn ($i) => $i->education || $i->experience);

        $b = $x->sheet('BOQ');
        $b->width('A', 5)->width('B', 46)->width('C', 9)->width('D', 9)->width('E', 18)->width('F', 18)->width('G', 7)->width('H', 15)->width('I', 16);
        $b->cell('A2', 'RENCANA ANGGARAN BIAYA', 'title');
        $b->merge('A2:I2');
        $b->height(2, 20);
        $b->cell('A3', $p->work_title, 'subtitle');
        $b->merge('A3:I3');

        $hr = 5;
        $b->cell("A{$hr}", 'NO', 'header');
        $b->cell("B{$hr}", 'KEGIATAN', 'header');
        $b->cell("C{$hr}", 'VOLUME', 'header');
        $b->cell("D{$hr}", 'SATUAN', 'header');
        if ($hasQual) {
            $b->cell("E{$hr}", 'PENDIDIKAN MINIMAL', 'header');
            $b->cell("F{$hr}", 'PENGALAMAN', 'header');
            $b->cell("G{$hr}", 'MM', 'header');
            $b->cell("H{$hr}", 'HARGA SATUAN', 'header');
            $b->cell("I{$hr}", 'JUMLAH', 'header');
        } else {
            $b->cell("E{$hr}", 'MM', 'header');
            $b->cell("F{$hr}", 'HARGA SATUAN', 'header');
            $b->cell("G{$hr}", 'JUMLAH', 'header');
            $b->merge("G{$hr}:I{$hr}");
        }
        $b->height($hr, 26);

        $money = fn (string $ref, $v, string $st = 'money') => $b->cell($ref, $v, $st);

        $row = $hr + 1;
        $jumlahCols = $hasQual ? ['H' => 'price', 'I' => 'amount'] : ['F' => 'price', 'G' => 'amount'];
        foreach (['A', 'B'] as $sec) {
            $secItems = $items->where('section', $sec);
            if ($secItems->isEmpty()) {
                continue;
            }
            // Baris judul seksi
            $b->cell("A{$row}", "{$sec}. ", 'bold');
            $b->cell("B{$row}", strtoupper($p->sectionLabel($sec)), 'bold');
            $row++;

            $no = 0;
            $buildGroups = fn ($collection) => $collection->groupBy(fn ($i) => $i->group_label ?: '')
                ->map(fn ($g) => ['label' => $g->first()->group_label, 'items' => $g->values()]);
            foreach ($buildGroups($secItems) as $group) {
                if ($group['label']) {
                    $b->cell("B{$row}", strtoupper($group['label']), 'bold');
                    $row++;
                    $no = 0; // penomoran per grup (meniru arsip 073)
                }
                foreach ($group['items'] as $i) {
                    $no++;
                    $b->cell("A{$row}", $no, 'bordCenter');
                    $b->cell("B{$row}", $i->description, 'bordWrap');
                    $b->cell("C{$row}", 0 + $i->volume, 'bordCenter');
                    $b->cell("D{$row}", $i->unit, 'bordCenter');
                    $col = 'E';
                    if ($hasQual) {
                        $b->cell("E{$row}", $i->education, 'bordWrap');
                        $b->cell("F{$row}", $i->experience, 'bordWrap');
                        $col = 'G';
                    }
                    $colIdx = XlsxSheet::colIndex($col);
                    $b->cell(XlsxSheet::colLetter($colIdx) . "{$row}", 0 + $i->mm, 'bordCenter');
                    $b->cell(XlsxSheet::colLetter($colIdx + 1) . "{$row}", (float) $i->price, 'money');
                    $b->cell(XlsxSheet::colLetter($colIdx + 2) . "{$row}", (float) $i->amount, 'money');
                    $row++;
                }
            }
            // Total seksi
            $labelCol = $hasQual ? 'G' : 'E';
            $valCol = $hasQual ? 'I' : 'G';
            $b->cell("{$labelCol}{$row}", 'TOTAL ' . $sec . ' — ' . strtoupper($p->sectionLabel($sec)), 'bold');
            $money("{$valCol}{$row}", (float) $p->{'total_' . strtolower($sec)}, 'moneyBold');
            $row += 2;
        }

        // Ringkasan bawah BOQ (arsip 073: JUMLAH / PPN / TOTAL)
        $labelCol = $hasQual ? 'G' : 'E';
        $valCol = $hasQual ? 'I' : 'G';
        $b->cell("{$labelCol}{$row}", 'JUMLAH ', 'bold');
        $money("{$valCol}{$row}", (float) $p->total, 'moneyBold');
        $row++;
        if ($p->include_ppn) {
            $b->cell("{$labelCol}{$row}", 'PPN ' . rtrim(rtrim(number_format($p->ppn_percent, 2, '.', ''), '0'), '.') . ' %');
            $money("{$valCol}{$row}", (float) $p->ppn_amount);
            $row++;
        }
        $b->cell("{$labelCol}{$row}", 'TOTAL', 'bold');
        $money("{$valCol}{$row}", (float) $p->grand_total, 'moneyBold');
        $row++;
        if ($p->rounded_total && (float) $p->rounded_total !== (float) $p->grand_total) {
            $b->cell("{$labelCol}{$row}", 'DIBULATKAN', 'bold');
            $money("{$valCol}{$row}", (float) $p->rounded_total, 'moneyBold');
            $row++;
        }
        $row++;
        $b->cell("A{$row}", 'Terbilang : "' . $terbilang . '"', 'italic');
        $b->merge("A{$row}:I{$row}");

        // ================= SHEET 3: REKAP =================
        $k = $x->sheet('REKAP');
        $k->width('A', 3)->width('B', 6)->width('C', 56)->width('D', 20);
        $k->cell('B8', 'REKAPITULASI HARGA PENAWARAN', 'title');
        $k->merge('B8:D8');
        $k->height(8, 22);
        $k->cell('B9', $p->work_title, 'subtitle');
        $k->merge('B9:D9');

        $k->cell('B11', 'NO', 'header');
        $k->cell('C11', 'URAIAN KEGIATAN', 'header');
        $k->cell('D11', 'JUMLAH HARGA (Rp)', 'header');
        $k->height(11, 24);

        $k->cell('B12', 'A.', 'bordCenter');
        $k->cell('C12', strtoupper($p->sectionLabel('A')), 'bord');
        $k->cell('D12', (float) $p->total_a, 'money');
        $k->cell('B13', 'B.', 'bordCenter');
        $k->cell('C13', strtoupper($p->sectionLabel('B')), 'bord');
        $k->cell('D13', (float) $p->total_b, 'money');
        $k->cell('C14', 'TOTAL (A + B)');
        $k->cell('D14', (float) $p->total, 'moneyBold');
        if ($p->include_ppn) {
            $k->cell('C15', 'PPN ' . rtrim(rtrim(number_format($p->ppn_percent, 2, '.', ''), '0'), '.') . ' %');
            $k->cell('D15', (float) $p->ppn_amount, 'money');
        }
        $k->cell('C16', 'GRAND TOTAL', 'bold');
        $k->cell('D16', (float) $p->grand_total, 'moneyBold');
        if ($p->rounded_total && (float) $p->rounded_total !== (float) $p->grand_total) {
            $k->cell('C17', 'DIBULATKAN', 'bold');
            $k->cell('D17', (float) $p->rounded_total, 'moneyBold');
        }
        $k->cell('B18', 'Terbilang : "' . $terbilang . '"', 'italic');
        $k->merge('B18:D18');

        $r = 20;
        if ($p->notes) {
            $k->cell("B{$r}", 'Catatan:', 'bold');
            $r++;
            foreach (array_filter(array_map('trim', explode("\n", (string) $p->notes))) as $line) {
                $k->cell("B{$r}", $line);
                $r++;
            }
            $r++;
        }
        if ($p->termin_notes) {
            foreach (array_filter(array_map('trim', explode("\n", (string) $p->termin_notes))) as $line) {
                $k->cell("B{$r}", $line);
                $r++;
            }
        } else {
            foreach ([1 => 'I', 2 => 'II', 3 => 'III'] as $n => $rom) {
                $pct = (int) $p->{'termin' . $n};
                if ($pct > 0) {
                    $ket = ['I' => 'saat SPK diterima', 'II' => 'dari Nilai Pekerjaan sesuai progres', 'III' => 'setelah pekerjaan selesai / dokumen terbit'][$rom];
                    $k->cell("B{$r}", "Termin {$rom} sebesar {$pct}% {$ket}");
                    $r++;
                }
            }
        }

        $sig = $r + 2;
        $k->cell("D{$sig}", 'Hormat Kami,');
        $k->cell('D' . ($sig + 1), $company, 'bold');
        $k->cell("D" . ($sig + 6), $signer, 'bold');
        $k->cell("D" . ($sig + 7), $signerTitle);

        return $x->buffer();
    }
}
