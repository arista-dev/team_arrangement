<?php

use App\Database\PartialUniqueIndex;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TAMBAHAN: desain Anda memakai karyawan_id, tetapi tabel karyawan belum didefinisikan.
 * Struktur ini disesuaikan dengan prototipe (kode KF-001, nama, tier LEADER/SENIOR/JUNIOR).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20);               // mis. KF-001
            $table->string('nama', 150);
            $table->string('tier', 20)->nullable();   // nilai dari standard_values (key = 'tier')
            $table->boolean('deleted')->default(false);
        });

        PartialUniqueIndex::whereNotDeleted('karyawan', ['kode'], 'karyawan_kode_active_unique');
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan');
    }
};
