<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * assignment_temporary : staging/draft perubahan sebelum di-apply
 * log_assignment       : riwayat perubahan yang sudah diterapkan (struktur sama, sesuai desain "log_assignment = assignment_temporary")
 */
return new class extends Migration
{
    private array $tables = ['assignment_temporary', 'log_assignment'];

    public function up(): void
    {
        foreach ($this->tables as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('batch_name', 30);     // batch-YYYYDDMM-NN, lihat LogAssignment::nextBatchName()
                $table->foreignId('karyawan_id')->constrained('karyawan')->restrictOnDelete();
                $table->foreignId('before_site_id')->nullable()->constrained('site')->restrictOnDelete();
                $table->foreignId('after_site_id')->nullable()->constrained('site')->restrictOnDelete();
                $table->string('before_status_kehadiran', 30)->nullable();
                $table->string('after_status_kehadiran', 30)->nullable();
                $table->string('before_alasan_mutasi', 30)->nullable();
                $table->string('after_alasan_mutasi', 30)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();

                $table->index(['karyawan_id', 'created_at']);
                $table->index('created_by');
                $table->index('batch_name');
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables) as $name) {
            Schema::dropIfExists($name);
        }
    }
};
