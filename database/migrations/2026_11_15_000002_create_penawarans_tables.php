<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nomor dokumen resmi DBK utk invoice (mis. 048/DBK/INV/VIII/2026)
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('doc_number', 60)->nullable()->after('number');
            $table->string('unit', 30)->nullable()->after('status');
            $table->text('payment_note')->nullable()->after('terms');
        });

        Schema::create('penawarans', function (Blueprint $table) {
            $table->id();
            $table->string('number', 60)->unique();          // 073/DBK/PNW/SLF/VI/2026
            $table->string('doc_type_code', 10)->default('SLF'); // SLF / RKK / dll
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->date('date');
            $table->string('perihal');                        // Penawaran Jasa Pengurusan SLF
            $table->string('work_title');                     // BIAYA PENGURUSAN (SLF) ...
            $table->text('intro')->nullable();                // paragraf "Sehubungan dengan..."
            $table->text('process_steps')->nullable();        // tahapan proses (bullet per baris)
            $table->boolean('include_ppn')->default(false);
            $table->decimal('ppn_percent', 5, 2)->default(11);
            $table->unsignedTinyInteger('termin1')->default(30);
            $table->unsignedTinyInteger('termin2')->default(40);
            $table->unsignedTinyInteger('termin3')->default(30);
            $table->decimal('total_a', 15, 2)->default(0);    // Biaya Langsung Personil
            $table->decimal('total_b', 15, 2)->default(0);    // Biaya Operasional
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('ppn_amount', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->text('notes')->nullable();                // catatan rekap
            $table->string('status', 20)->default('draft');   // draft | sent | won | lost
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('penawaran_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penawaran_id')->constrained('penawarans')->cascadeOnDelete();
            $table->string('section', 2)->default('A');       // A = Personil, B = Operasional
            $table->string('group_label')->nullable();        // BEBAN BIAYA TENAGA AHLI dll
            $table->string('description');
            $table->decimal('volume', 10, 2)->default(1);
            $table->string('unit', 20)->default('org');
            $table->decimal('mm', 10, 2)->default(1);         // Month/Man
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);     // volume * mm * price
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penawaran_items');
        Schema::dropIfExists('penawarans');
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['doc_number', 'unit', 'payment_note']);
        });
    }
};
