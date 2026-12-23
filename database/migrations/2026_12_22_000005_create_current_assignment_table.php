<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel LIVE: satu baris per karyawan = posisi & status saat ini.
 * status_kehadiran dan mutasi_type berisi kode dari standard_values (divalidasi di aplikasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('current_assignment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->unique()->constrained('karyawan')->restrictOnDelete();
            $table->foreignId('site_id')->constrained('site')->restrictOnDelete();
            $table->string('status_kehadiran', 30);
            $table->string('mutasi_type', 30)->nullable();     // alasan mutasi terakhir
            $table->timestamp('updated_at')->useCurrent();     // desain Anda tidak memakai created_at

            $table->index(['site_id', 'status_kehadiran']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('current_assignment');
    }
};
