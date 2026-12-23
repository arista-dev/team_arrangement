<?php

use App\Database\PartialUniqueIndex;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master nilai baku (lookup). Contoh isi:
 *   key = 'status_kehadiran' | value = 'PRESENT' | label = 'Hadir / Bertugas'
 *   key = 'alasan_mutasi'    | value = 'TRANSFER' | label = 'Rotasi / Pindah Lokasi'
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standard_values', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50);
            $table->string('value', 50);
            $table->string('label', 150);
            $table->boolean('deleted')->default(false);

            $table->index('key');
        });

        PartialUniqueIndex::whereNotDeleted('standard_values', ['key', 'value'], 'standard_values_key_value_active_unique');
    }

    public function down(): void
    {
        Schema::dropIfExists('standard_values');
    }
};
