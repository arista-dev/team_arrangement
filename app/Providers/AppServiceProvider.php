<?php

namespace App\Providers;

use App\Database\SqlServerSchemaConnection;
use App\Models\User;
use Aws\SecretsManager\SecretsManagerClient;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Koneksi SQL Server yang mengenal schema "tx"
        Connection::resolverFor('sqlsrv', fn (...$args) => new SqlServerSchemaConnection(...$args));
    }

    public function boot(): void
    {
        // Hak akses diambil dari tabel role_access
        foreach (array_keys(config('arrangement.access')) as $access) {
            Gate::define($access, fn (User $user) => $user->hasAccess($access));
        }

        if ($this->app->environment(['production', 'staging'])) {
            URL::forceScheme('https');
        }

        // Kredensial AWS hanya dibutuhkan bila aplikasi memakai database bersama.
        // Dengan DB_CONNECTION=sqlite (database dummy) atau saat tes, AWS tidak dipanggil.
        if (in_array(config('database.default'), ['sqlsrv', 'pgsql'], true) && ! $this->app->environment('testing')) {
            // Database di AWS bisa dipakai bersama: blokir migrate:fresh/refresh/reset/rollback dan db:wipe
            DB::prohibitDestructiveCommands();

            $this->configureDatabaseFromAws(config('database.default'));
        }
    }

    private function configureDatabaseFromAws(string $connection): void
    {
        try {
            if ($this->app->environment(['production', 'staging'])) {
                $secret = $this->awsSecret('aws_db_secrets_central', 'adms/DB-ARISTA-CENTRAL/ars-tracking/sql');
            } else {
                $secret = $this->awsSecret('aws_db_secrets', 'adms/DB-ADMS-AAP-NEW/API-BKL/sql', ['profile' => 'adms-prod-dev']);
            }

            // Secret bawaan AWS RDS memakai "dbname", secret buatan sendiri bisa "database"
            $secret['database'] ??= $secret['dbname'] ?? $secret['db_name'] ?? config("database.connections.{$connection}.database");

            foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
                if (blank($secret[$key] ?? null)) {
                    // Hanya nama kunci yang ditampilkan, bukan isinya
                    throw new \RuntimeException("Secret AWS tidak berisi \"{$key}\". Kunci yang ada: " . implode(', ', array_keys(array_filter($secret, filled(...))))
                        . ($key === 'database' ? '. Isi nama database lewat DB_DATABASE di .env.' : '.'));
                }
                Config::set("database.connections.{$connection}.{$key}", $secret[$key]);
            }

            DB::purge($connection);
        } catch (\Throwable $e) {
            Log::error('AWS BOOT FAILED', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Temporarily rethrow to expose the actual failure.
            throw $e;
        }
    }

    /**
     * Cache secret selama 6 jam agar tidak boros request API ke AWS.
     * Memakai store "file", bukan store bawaan (database): koneksi database
     * belum bisa dipakai sebelum secret ini didapat. Isinya dienkripsi dengan APP_KEY.
     */
    private function awsSecret(string $cacheKey, string $secretId, array $clientOptions = []): array
    {
        $encrypted = Cache::store('file')->remember($cacheKey, 21600, function () use ($secretId, $clientOptions) {
            $client = new SecretsManagerClient($clientOptions + [
                'version' => 'latest',
                'region' => 'ap-southeast-1',
            ]);

            return Crypt::encryptString($client->getSecretValue(['SecretId' => $secretId])['SecretString']);
        });

        return json_decode(Crypt::decryptString($encrypted), true, flags: JSON_THROW_ON_ERROR);
    }
}
