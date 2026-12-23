<?php

namespace App\Database;

use Illuminate\Support\Facades\DB;

/** Unique index bersyarat untuk SQLite, PostgreSQL, dan SQL Server (tidak didukung MySQL/MariaDB). */
class PartialUniqueIndex
{
    /** Unik hanya di antara baris yang deleted = false. */
    public static function whereNotDeleted(string $table, array $columns, string $name): void
    {
        $false = DB::getDriverName() === 'sqlsrv' ? '0' : 'false';

        self::create($table, DB::getQueryGrammar()->columnize($columns), $name, "deleted = {$false}");
    }

    /** Paling banyak SATU baris dengan $column IS NULL. */
    public static function singleNull(string $table, string $column, string $name): void
    {
        // SQL Server menganggap dua NULL sebagai duplikat, jadi kolomnya sendiri cukup.
        // SQLite dan PostgreSQL tidak, sehingga dipakai ekspresi konstan.
        $key = DB::getDriverName() === 'sqlsrv' ? $column : '(TRUE)';

        self::create($table, $key, $name, "{$column} IS NULL");
    }

    private static function create(string $table, string $key, string $name, string $where): void
    {
        DB::statement(sprintf('CREATE UNIQUE INDEX %s ON %s (%s) WHERE %s', $name, DB::getQueryGrammar()->wrapTable($table), $key, $where));
    }
}
