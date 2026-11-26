<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Penawaran;
use App\Models\User;
use App\Services\DocHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => 'Password123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->client = Client::create(['company' => 'RSUD Test', 'city' => 'Jakarta']);
    }

    public function test_terbilang(): void
    {
        $this->assertSame('Seratus Tiga Puluh Juta Empat Ratus Dua Puluh Lima Ribu Rupiah', DocHelper::terbilang(130425000));
        $this->assertSame('Nol Rupiah', DocHelper::terbilang(0));
        $this->assertSame('Satu Juta Rupiah', DocHelper::terbilang(1000000));
    }

    public function test_roman_month(): void
    {
        $this->assertSame('I', DocHelper::romanMonth(1));
        $this->assertSame('VIII', DocHelper::romanMonth(8));
        $this->assertSame('XII', DocHelper::romanMonth(12));
    }

    public function test_doc_number_sequence_is_global_per_year(): void
    {
        $d1 = now();
        $n1 = DocHelper::nextDocNumber('PNW', 'SLF', $d1);
        $this->assertStringContainsString('/DBK/PNW/SLF/', $n1);

        // Simpan lalu nomor berikutnya harus bertambah
        Penawaran::create([
            'number' => $n1,
            'doc_type_code' => 'SLF',
            'client_id' => $this->client->id,
            'date' => $d1,
            'perihal' => 'Test',
            'work_title' => 'Test',
            'status' => 'draft',
        ]);

        $n2 = DocHelper::nextDocNumber('INV', null, $d1);
        $this->assertStringContainsString('/DBK/INV/', $n2);
        $this->assertNotSame(substr($n1, 0, 3), substr($n2, 0, 3), 'Urutan global antar modul harus berlanjut');
    }

    public function test_penawaran_crud_and_print(): void
    {
        $payload = [
            'client_id' => $this->client->id,
            'date' => now()->toDateString(),
            'doc_type_code' => 'SLF',
            'perihal' => 'Penawaran Jasa Pengurusan SLF',
            'work_title' => 'Biaya Pengurusan SLF Gedung Test',
            'include_ppn' => '1',
            'ppn_percent' => '11',
            'termin1' => '30', 'termin2' => '40', 'termin3' => '30',
            'status' => 'draft',
            'items' => [
                ['section' => 'A', 'group_label' => 'TENAGA AHLI', 'description' => 'Ahli Arsitektur', 'volume' => '1', 'unit' => 'org', 'mm' => '2', 'price' => '9000000'],
                ['section' => 'B', 'group_label' => 'OPERASIONAL', 'description' => 'ATK', 'volume' => '1', 'unit' => 'lot', 'mm' => '1', 'price' => '1000000'],
            ],
        ];

        $res = $this->actingAs($this->admin)->post('/penawarans', $payload);
        $res->assertRedirect();

        $p = Penawaran::first();
        $this->assertNotNull($p);
        // A: 1*2*9.000.000 = 18.000.000 | B: 1.000.000 | total 19jt + PPN 11% = 21.090.000
        $this->assertEquals(18_000_000, $p->total_a);
        $this->assertEquals(1_000_000, $p->total_b);
        $this->assertEquals(21_090_000, $p->grand_total);
        $this->assertSame(2, $p->items()->count());

        // Cetak dokumen 3 halaman
        $this->actingAs($this->admin)
            ->get("/penawarans/{$p->id}/print")
            ->assertOk()
            ->assertSee('Surat Penawaran')
            ->assertSee('RENCANA ANGGARAN BIAYA')
            ->assertSee('REKAPITULASI HARGA PENAWARAN')
            ->assertSee('Terbilang')
            ->assertSee('GRAND TOTAL');
    }

    public function test_invoice_print_and_kwitansi(): void
    {
        $invoice = Invoice::create([
            'number' => 'INV-TEST-1',
            'doc_number' => '001/DBK/INV/XI/2026',
            'client_id' => $this->client->id,
            'invoice_date' => now(),
            'due_date' => now()->addDays(14),
            'subtotal' => 10_000_000,
            'tax_percent' => 11,
            'tax_amount' => 1_100_000,
            'discount' => 0,
            'total' => 11_100_000,
            'status' => 'sent',
            'unit' => 'Lot',
        ]);
        $invoice->items()->create(['description' => 'Termin I 30%', 'qty' => 1, 'price' => 10_000_000, 'amount' => 10_000_000]);

        $this->actingAs($this->admin)
            ->get("/invoices/{$invoice->id}/print")
            ->assertOk()
            ->assertSee('INVOICE')
            ->assertSee('001/DBK/INV/XI/2026')
            ->assertSee('Payment Details');

        $this->actingAs($this->admin)
            ->get("/invoices/{$invoice->id}/kwitansi")
            ->assertOk()
            ->assertSee('KWITANSI')
            ->assertSee('KWT');
    }

    public function test_offline_page_available(): void
    {
        $this->get('/offline')->assertOk()->assertSee('Anda Sedang Offline');
    }

    public function test_penawaran_boq_kualifikasi_subtotal_dan_label_seksi_kustom(): void
    {
        // Replikasi arsip 070/073: sub-total per grup, label seksi B kustom, kualifikasi tenaga ahli
        $payload = [
            'client_id' => $this->client->id,
            'date' => now()->toDateString(),
            'doc_type_code' => 'SLF',
            'perihal' => 'Penawaran Jasa Pengurusan SLF',
            'work_title' => 'Biaya Pengurusan SLF RSUD Test',
            'section_b_label' => 'BIAYA LANGSUNG NON PERSONIL',
            'include_ppn' => '0',
            'include_pph' => '1',
            'ppn_percent' => '11',
            'termin1' => '30', 'termin2' => '40', 'termin3' => '30',
            'termin_notes' => "Termin I sebesar 30% saat SPK diterima\nTermin II sebesar 40% setelah Paparan Sidang SLF\nTermin III sebesar 30% setelah SLF terbit",
            'rounded_total' => '300000000',
            'status' => 'draft',
            'items' => [
                ['section' => 'A', 'group_label' => 'BEBAN BIAYA TENAGA AHLI', 'description' => 'Tenaga ahli Arsitektur', 'volume' => '1', 'unit' => 'org', 'education' => 'Strata 1 (S1)', 'experience' => '10 Tahun/Ahli Utama', 'mm' => '4', 'price' => '9000000'],
                ['section' => 'A', 'group_label' => 'BEBAN BIAYA TENAGA PENDUKUNG', 'description' => 'Drafter', 'volume' => '1', 'unit' => 'org', 'mm' => '4', 'price' => '5000000'],
                ['section' => 'B', 'group_label' => null, 'description' => 'Sewa Peralatan Survey', 'volume' => '1', 'unit' => 'set', 'mm' => '1', 'price' => '3000000'],
            ],
        ];

        $this->actingAs($this->admin)->post('/penawarans', $payload)->assertRedirect();

        $p = Penawaran::latest('id')->first();
        $this->assertSame('Strata 1 (S1)', $p->items->firstWhere('description', 'Tenaga ahli Arsitektur')->education);
        $this->assertTrue($p->include_pph);

        $html = $this->actingAs($this->admin)->get("/penawarans/{$p->id}/print")->assertOk()->getContent();

        $this->assertStringContainsString('B. BIAYA LANGSUNG NON PERSONIL', $html, 'Label seksi B kustom harus tercetak');
        $this->assertStringContainsString('Pendidikan', $html, 'Kolom kualifikasi harus muncul');
        $this->assertStringContainsString('10 Tahun/Ahli Utama', $html);
        $this->assertStringContainsString('Sub Total I. BEBAN BIAYA TENAGA AHLI', $html, 'Sub-total per grup harus tercetak');
        $this->assertStringContainsString('DIBULATKAN (Rp)', $html);
        $this->assertStringContainsString('Termin II sebesar 40% setelah Paparan Sidang SLF', $html, 'Teks termin kustom harus dipakai');
        $this->assertStringContainsString('Biaya penawaran sudah termasuk PPh', $html, 'Catatan PPh otomatis harus tercetak');
    }

    public function test_invoice_termin_prefill_dari_penawaran(): void
    {
        $p = Penawaran::create([
            'number' => '048/DBK/PNW/SLF/XI/2026',
            'doc_type_code' => 'SLF',
            'client_id' => $this->client->id,
            'date' => now(),
            'perihal' => 'Penawaran Jasa Pengurusan SLF',
            'work_title' => 'Biaya Pengurusan SLF Seasons City',
            'include_ppn' => true,
            'ppn_percent' => 11,
            'termin1' => 30, 'termin2' => 40, 'termin3' => 30,
            'grand_total' => 33_000_000,
            'status' => 'won',
        ]);

        $res = $this->actingAs($this->admin)->get('/invoices/create?penawaran=' . $p->id . '&termin=1')->assertOk();
        $res->assertSee('Pembayaran Termin I sebesar 30%')
            ->assertSee('total nilai kontrak')
            ->assertSee('Include PPN');

        // Simpan dgn PPN inklusif (arsip 048): 30% × 33jt = 9.900.000 → DPP 8.918.918,92 + PPN 981.081,08
        $this->actingAs($this->admin)->post('/invoices', [
            'client_id' => $this->client->id,
            'penawaran_id' => $p->id,
            'termin_no' => '1',
            'spk_ref' => '023/SPK/SONCI/VIII/2026',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'tax_percent' => '11',
            'ppn_inclusive' => '1',
            'discount' => '0',
            'status' => 'draft',
            'unit' => 'Lot',
            'items' => [['description' => 'Pembayaran Termin I sebesar 30%', 'qty' => '1', 'price' => '9900000']],
        ])->assertRedirect();

        $inv = Invoice::latest('id')->first();
        $this->assertEquals(9_900_000, $inv->total);
        $this->assertEqualsWithDelta(8_918_918.92, $inv->subtotal, 0.01);
        $this->assertEqualsWithDelta(981_081.08, $inv->tax_amount, 0.01);
        $this->assertSame(1, $inv->termin_no);
        $this->assertSame('Termin I (30%)', $inv->terminLabel());

        $html = $this->actingAs($this->admin)->get("/invoices/{$inv->id}/print")->assertOk()->getContent();
        $this->assertStringContainsString('Berdasarkan No. 023/SPK/SONCI/VIII/2026', $html);
        $this->assertStringContainsString('8.918.919', $html, 'Harga satuan DPP harus tampil saat PPN inklusif');
    }

    public function test_pwa_assets_exist(): void
    {
        // Manifest kini dinamis (route), ikon & SW tetap file statis
        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertJsonPath('short_name', 'DBK CRM')
            ->assertJsonPath('lang', 'id');
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
        $this->assertFileExists(public_path('icons/icon-maskable-512.png'));
    }

    public function test_dokumen_print_menampilkan_ttd_digital_bila_diisi(): void
    {
        $p = Penawaran::create([
            'number' => '050.DBK.PNW.SLF.X.2026_TEST',
            'doc_type_code' => 'SLF',
            'client_id' => $this->client->id,
            'date' => now(),
            'perihal' => 'Penawaran Test',
            'work_title' => 'Pekerjaan Test',
            'status' => 'sent',
        ]);

        $inv = Invoice::create([
            'number' => 'INV-2026-0001',
            'client_id' => $this->client->id,
            'invoice_date' => now(),
            'due_date' => now()->addDays(14),
            'total' => 111000000,
            'status' => 'sent',
            'created_by' => $this->admin->id,
        ]);

        // Sebelum ttd diisi: tidak ada <img> ttd di dokumen
        $this->actingAs($this->admin)
            ->get("/penawarans/{$p->id}/print")
            ->assertOk()
            ->assertDontSee('signatures/');

        // Isi tanda tangan digital dari Pengaturan
        \App\Models\Setting::set('signature_path', 'signatures/ttd-test.png');
        \App\Models\Setting::set('signature_name', 'Hendro Permana');
        \App\Models\Setting::set('signature_title', 'Direktur Utama');

        $penawaran = $this->actingAs($this->admin)->get("/penawarans/{$p->id}/print")->assertOk();
        $penawaran->assertSee('storage/signatures/ttd-test.png', false)
            ->assertSee('Tanda tangan digital')
            ->assertSee('Direktur Utama');

        $this->actingAs($this->admin)
            ->get("/invoices/{$inv->id}/print")
            ->assertOk()
            ->assertSee('storage/signatures/ttd-test.png', false);

        $this->actingAs($this->admin)
            ->get("/invoices/{$inv->id}/kwitansi")
            ->assertOk()
            ->assertSee('storage/signatures/ttd-test.png', false);
    }

    public function test_penawaran_export_excel(): void
    {
        $p = Penawaran::create([
            'number' => '073.DBK.PNW.SLF.XI.2026_TESTX',
            'doc_type_code' => 'SLF',
            'client_id' => $this->client->id,
            'date' => now(),
            'perihal' => 'Penawaran Jasa Pengurusan SLF',
            'work_title' => 'Biaya Pengurusan SLF Test',
            'intro' => 'Sehubungan dengan akan diprosesnya perizinan,',
            'process_steps' => "Langkah satu\nLangkah dua",
            'include_ppn' => true,
            'ppn_percent' => 11,
            'total_a' => 109500000,
            'total_b' => 8000000,
            'total' => 117500000,
            'ppn_amount' => 12925000,
            'grand_total' => 130425000,
            'notes' => "Termin I sebesar 30% saat SPK diterima",
            'status' => 'sent',
        ]);
        foreach ([
            ['A', 'BEBAN BIAYA TENAGA AHLI', 'Tenaga Ahli Arsitektur', 1, 'org', 1, 9500000, 'Strata 1 (S1)', '10 Tahun/Ahli Utama'],
            ['B', null, 'Sewa Peralatan Survey', 1, 'set', 1, 3000000, null, null],
        ] as $i => [$sec, $grp, $desc, $vol, $unit, $mm, $price, $edu, $exp]) {
            \App\Models\PenawaranItem::create([
                'penawaran_id' => $p->id, 'section' => $sec, 'group_label' => $grp,
                'description' => $desc, 'volume' => $vol, 'unit' => $unit, 'mm' => $mm,
                'price' => $price, 'amount' => $vol * $mm * $price,
                'education' => $edu, 'experience' => $exp, 'sort_order' => $i,
            ]);
        }

        $res = $this->actingAs($this->admin)->get("/penawarans/{$p->id}/export");
        $res->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // Validasi isi file: unzip & periksa sheet + nilai kunci
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($tmp, $res->streamedContent());
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmp));
        $workbook = $zip->getFromName('xl/workbook.xml');
        $this->assertStringContainsString('PNW', $workbook);
        $this->assertStringContainsString('BOQ', $workbook);
        $this->assertStringContainsString('REKAP', $workbook);

        $sheet2 = $zip->getFromName('xl/worksheets/sheet2.xml'); // BOQ
        $this->assertStringContainsString('PENDIDIKAN MINIMAL', $sheet2, 'kolom kualifikasi muncul bila item punya edu/exp');
        $this->assertStringContainsString('Tenaga Ahli Arsitektur', $sheet2);
        $this->assertStringContainsString('130425000', $sheet2, 'grand total sebagai angka');

        $sheet3 = $zip->getFromName('xl/worksheets/sheet3.xml'); // REKAP
        $this->assertStringContainsString('GRAND TOTAL', $sheet3);
        $this->assertStringContainsString('Seratus Tiga Puluh Juta', $sheet3, 'terbilang ikut tercetak');

        $sheet1 = $zip->getFromName('xl/worksheets/sheet1.xml'); // PNW
        $this->assertStringContainsString('073.DBK.PNW.SLF.XI.2026_TESTX', $sheet1);

        $zip->close();
        unlink($tmp);

        // Tombol export tersedia di halaman index
        $this->actingAs($this->admin)->get('/penawarans')
            ->assertOk()
            ->assertSee('penawarans/' . $p->id . '/export');
    }
}
