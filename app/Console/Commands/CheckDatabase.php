<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Pemeriksaan sebelum migrate ke database bersama. Hanya membaca, tidak mengubah apa pun. */
class CheckDatabase extends Command
{
    protected $signature = 'arrangement:check-db';

    protected $description = 'Periksa schema, izin, dan tabel bentrok di SQL Server / PostgreSQL sebelum migrate (hanya membaca)';

    private const TABLES = [
        'users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'site', 'role', 'role_access',
        'user_role', 'standard_values', 'karyawan', 'current_assignment', 'assignment_temporary',
        'log_assignment', 'arrangement_lock',
    ];

    public function handle(): int
    {
        $driver = DB::getDriverName();
        if (! in_array($driver, ['sqlsrv', 'pgsql'], true)) {
            $this->error('Koneksi aktif bukan SQL Server atau PostgreSQL. Atur DB_CONNECTION di .env terlebih dahulu.');

            return self::FAILURE;
        }

        [$schema, $info, $schemaExists, $canCreate, $existing] = $driver === 'sqlsrv' ? $this->inspectSqlServer() : $this->inspectPgsql();

        $this->line("Database: {$info->db} | User: {$info->usr} | Schema: {$schema} | Versi: {$info->versi}");

        if (! $schemaExists) {
            $this->error("Schema \"{$schema}\" belum ada (atau tidak terlihat oleh user ini). Minta admin database membuatnya.");

            return self::FAILURE;
        }

        $existing = collect($existing)->map(fn ($row) => strtolower($row->name));

        if ($existing->contains(config('database.migrations.table'))) {
            $this->info('Migrasi aplikasi ini sudah pernah dijalankan di sini. Lihat: php artisan migrate:status');

            return self::SUCCESS;
        }
        if ($clash = $existing->intersect(self::TABLES)->sort()->values()->all()) {
            $this->error("BENTROK: tabel ini sudah ada di schema \"{$schema}\": " . implode(', ', $clash));
            $this->line('Jangan jalankan migrate.');

            return self::FAILURE;
        }
        if (! $canCreate) {
            $this->error("User tidak punya izin membuat tabel di schema \"{$schema}\". Tidak ada bentrok yang terlihat, tetapi migrate akan gagal.");

            return self::FAILURE;
        }

        $this->info('AMAN: tidak ada tabel yang bentrok. Lanjutkan dengan php artisan migrate.');

        return self::SUCCESS;
    }

    private function inspectSqlServer(): array
    {
        $schema = config('database.connections.sqlsrv.schema');

        return [
            $schema,
            DB::selectOne("select db_name() as db, suser_sname() as usr, cast(serverproperty('ProductVersion') as nvarchar(50)) as versi"),
            (bool) DB::selectOne('select 1 as ada from sys.schemas where name = ?', [$schema]),
            // Membuat tabel butuh CREATE TABLE di database dan ALTER di schema
            (bool) DB::selectOne(
                "select case when has_perms_by_name(db_name(), 'DATABASE', 'CREATE TABLE') = 1 and has_perms_by_name(quotename(cast(? as nvarchar(128))), 'SCHEMA', 'ALTER') = 1 then 1 else 0 end as boleh",
                [$schema],
            )->boleh,
            DB::select('select o.name from sys.objects o join sys.schemas s on s.schema_id = o.schema_id where s.name = ?', [$schema]),
        ];
    }

    private function inspectPgsql(): array
    {
        $schema = config('database.connections.pgsql.search_path');
        $exists = (bool) DB::selectOne('select 1 as ada from pg_namespace where nspname = ?', [$schema]);

        return [
            $schema,
            DB::selectOne("select current_database() as db, current_user as usr, current_setting('server_version') as versi"),
            $exists,
            $exists && DB::selectOne("select has_schema_privilege(?::text, 'USAGE') and has_schema_privilege(?::text, 'CREATE') as boleh", [$schema, $schema])->boleh,
            DB::select('select c.relname as name from pg_class c join pg_namespace n on n.oid = c.relnamespace where n.nspname = ?', [$schema]),
        ];
    }
}
