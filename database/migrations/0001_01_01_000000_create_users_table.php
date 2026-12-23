<?php

use App\Database\PartialUniqueIndex;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MENGGANTIKAN migration users bawaan Laravel (nama file sama, timpa).
 * Tabel pendukung bawaan (password_reset_tokens, sessions) tetap disertakan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username', 100);
            $table->string('email', 150);
            $table->string('password');
            $table->boolean('deleted')->default(false);
            $table->rememberToken();
        });

        PartialUniqueIndex::whereNotDeleted('users', ['username'], 'users_username_active_unique');
        PartialUniqueIndex::whereNotDeleted('users', ['email'], 'users_email_active_unique');

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
