<?php

use App\Database\PartialUniqueIndex;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TAMBAHAN: fitur "Single-Writer" di prototipe butuh tempat menyimpan global lock.
 * Desain Anda belum punya tabel untuk itu.
 * Baris dengan released_at IS NULL = lock aktif; unique index menjamin paling banyak satu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arrangement_lock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('started_at');
            $table->timestampTz('last_activity_at');            // dasar perhitungan lock kedaluwarsa
            $table->timestampTz('released_at')->nullable();
            $table->string('release_reason', 20)->nullable();   // APPLIED / DISCARDED / FORCE_RELEASED / EXPIRED
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
        });

        PartialUniqueIndex::singleNull('arrangement_lock', 'released_at', 'arrangement_lock_single_active');
    }

    public function down(): void
    {
        Schema::dropIfExists('arrangement_lock');
    }
};
