<?php

namespace App\Database;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SqlServerGrammar;

class SqlServerSchemaQueryGrammar extends SqlServerGrammar
{
    use QualifiesTablesWithSchema;

    public function wrapTable($table, $prefix = null)
    {
        return parent::wrapTable($this->qualifyTable($table), $prefix);
    }

    /** UPDATE satu tabel: SET [updated_at], bukan SET [site].[updated_at]. */
    protected function compileUpdateColumns(Builder $query, array $values)
    {
        if (empty($query->joins)) {
            $values = array_combine(array_map(fn ($column) => last(explode('.', $column)), array_keys($values)), $values);
        }

        return parent::compileUpdateColumns($query, $values);
    }
}
