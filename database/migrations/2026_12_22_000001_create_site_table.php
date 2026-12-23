<?php

use App\Database\PartialUniqueIndex;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->unsignedSmallInteger('sequence')->default(0);
            $table->boolean('deleted')->default(false);
        });

        PartialUniqueIndex::whereNotDeleted('site', ['nama'], 'site_nama_active_unique');
    }

    public function down(): void
    {
        Schema::dropIfExists('site');
    }
};
