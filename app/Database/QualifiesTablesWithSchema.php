<?php

namespace App\Database;

/**
 * Menambahkan schema (mis. "tx") ke setiap nama tabel: site -> [tx].[site].
 * SQL Server tidak punya search_path seperti PostgreSQL, dan mengubah default schema milik
 * login akan memengaruhi aplikasi lain yang memakai login yang sama.
 */
trait QualifiesTablesWithSchema
{
    /** Alias yang dibuat Laravel sendiri, bukan tabel sungguhan. */
    private const INTERNAL_ALIASES = ['temp_table', 'laravel_source'];

    private function qualifyTable(mixed $table): mixed
    {
        $schema = $this->connection->getConfig('schema');

        if (blank($schema) || ! is_string($table) || str_contains($table, '.') || in_array($table, self::INTERNAL_ALIASES, true)) {
            return $table;
        }

        return "{$schema}.{$table}";
    }

    /** Pada kolom cukup nama tabel: [site].[nama]. Bagian pertamanya bisa juga berupa alias. */
    protected function wrapSegments($segments)
    {
        $segments = array_values($segments);
        if (count($segments) > 1) {
            $segments[0] = $this->connection->getTablePrefix() . $segments[0];
        }

        return implode('.', array_map($this->wrapValue(...), $segments));
    }
}
