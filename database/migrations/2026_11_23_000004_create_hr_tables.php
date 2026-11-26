<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- Karyawan ----------
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('position', 100)->nullable();       // jabatan
            $table->string('department', 100)->nullable();     // divisi/departemen
            $table->date('join_date')->nullable();             // tanggal masuk
            $table->decimal('base_salary', 15, 2)->default(0); // gaji pokok
            $table->string('status', 20)->default('active');   // active | leave | resigned
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // akun login terkait
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // ---------- Absensi ----------
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('date');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('status', 20)->default('present'); // present | late | permit | sick | leave | absent
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['employee_id', 'date']);
        });

        // ---------- Tugas ----------
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();   // pegawai (akun login)
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete(); // pegawai (data karyawan)
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();   // pimpinan pemberi tugas
            $table->date('due_date')->nullable();
            $table->string('priority', 10)->default('medium'); // low | medium | high | urgent
            $table->string('status', 20)->default('pending');  // pending | on_progress | completed | cancelled
            $table->unsignedTinyInteger('progress')->default(0); // 0-100
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('employees');
    }
};
