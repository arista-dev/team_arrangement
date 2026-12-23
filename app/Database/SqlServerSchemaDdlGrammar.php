<?php

namespace App\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Grammars\SqlServerGrammar;
use Illuminate\Support\Fluent;

class SqlServerSchemaDdlGrammar extends SqlServerGrammar
{
    use QualifiesTablesWithSchema;

    public function wrapTable($table, $prefix = null)
    {
        return parent::wrapTable($this->qualifyTable($table instanceof Blueprint ? $table->getTable() : $table), $prefix);
    }

    /** SQL Server tidak mengenal "restrict"; padanannya "no action". */
    public function compileForeign(Blueprint $blueprint, Fluent $command)
    {
        foreach (['onDelete', 'onUpdate'] as $action) {
            if (strtolower((string) $command->{$action}) === 'restrict') {
                $command->{$action} = 'no action';
            }
        }

        return parent::compileForeign($blueprint, $command);
    }
}
