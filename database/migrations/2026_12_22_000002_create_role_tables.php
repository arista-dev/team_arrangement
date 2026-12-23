<?php

use App\Database\PartialUniqueIndex;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->boolean('deleted')->default(false);
        });
        PartialUniqueIndex::whereNotDeleted('role', ['nama'], 'role_nama_active_unique');

        Schema::create('role_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('role')->cascadeOnDelete();
            $table->string('access', 100);        // kode hak akses, mis. "arrangement.lock", "arrangement.force_release"
            $table->boolean('deleted')->default(false);

            $table->index('role_id');
        });
        PartialUniqueIndex::whereNotDeleted('role_access', ['role_id', 'access'], 'role_access_active_unique');

        Schema::create('user_role', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('role')->cascadeOnDelete();

            $table->unique(['user_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_role');
        Schema::dropIfExists('role_access');
        Schema::dropIfExists('role');
    }
};
