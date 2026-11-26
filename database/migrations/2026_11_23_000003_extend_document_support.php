<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Melengkapi kebutuhan dokumen nyata DBK (analisis arsip Excel):
 * - 070/073 PNW SLF : sub-total per grup, label seksi kustom, kualifikasi tenaga
 *                     ahli (pendidikan/pengalaman), baris DIBULATKAN, catatan PPh,
 *                     teks termin kustom per dokumen.
 * - 048 INV SKK     : invoice per termin terhubung penawaran, referensi No. SPK,
 *                     dukungan PPN inklusif (DPP = nilai / 1.11).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penawarans', function (Blueprint $table) {
            $table->string('section_a_label', 191)->nullable()->after('process_steps'); // default: BIAYA LANGSUNG PERSONIL
            $table->string('section_b_label', 191)->nullable()->after('section_a_label'); // default: BIAYA OPERASIONAL / BIAYA LANGSUNG NON PERSONIL
            $table->boolean('include_pph')->default(false)->after('ppn_percent');
            $table->text('tax_note')->nullable()->after('ppn_amount');      // kalimat pajak kustom; kosong = auto dari flag PPh/PPN
            $table->decimal('rounded_total', 15, 2)->nullable()->after('grand_total'); // baris "DIBULATKAN (Rp)"
            $table->text('termin_notes')->nullable()->after('termin3');     // 3 baris kustom (Tahap/Termin I–III)
        });

        Schema::table('penawaran_items', function (Blueprint $table) {
            $table->string('education', 100)->nullable()->after('unit');    // PENDIDIKAN MINIMAL (mis. Strata 1 (S1))
            $table->string('experience', 100)->nullable()->after('education'); // PENGALAMAN (mis. 10 Tahun/Ahli Utama)
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('penawaran_id')->nullable()->after('client_id')
                ->constrained('penawarans')->nullOnDelete();                 // invoice termin dari penawaran
            $table->unsignedTinyInteger('termin_no')->nullable()->after('penawaran_id'); // 1 | 2 | 3
            $table->string('spk_ref', 100)->nullable()->after('termin_no'); // "Berdasarkan No. SPK: 023/SPK/…"
            $table->boolean('ppn_inclusive')->default(false)->after('tax_percent'); // harga sudah termasuk PPN → DPP = nilai/(1+pct)
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('penawaran_id');
            $table->dropColumn(['termin_no', 'spk_ref', 'ppn_inclusive']);
        });

        Schema::table('penawaran_items', function (Blueprint $table) {
            $table->dropColumn(['education', 'experience']);
        });

        Schema::table('penawarans', function (Blueprint $table) {
            $table->dropColumn([
                'section_a_label', 'section_b_label', 'include_pph',
                'tax_note', 'rounded_total', 'termin_notes',
            ]);
        });
    }
};
