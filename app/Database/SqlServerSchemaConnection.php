<?php

namespace App\Database;

use Illuminate\Database\Schema\SqlServerBuilder;
use Illuminate\Database\SqlServerConnection;

/** Koneksi SQL Server yang seluruh tabelnya berada di schema dari config "schema". */
class SqlServerSchemaConnection extends SqlServerConnection
{
    public function getSchemaBuilder()
    {
        if ($this->schemaGrammar === null) {
            $this->useDefaultSchemaGrammar();
        }

        return new class($this) extends SqlServerBuilder
        {
            public function getCurrentSchemaName()
            {
                return $this->connection->getConfig('schema') ?: parent::getCurrentSchemaName();
            }

            // Tanpa ini hasTable() dkk. akan melihat schema bawaan login (biasanya dbo)
            public function parseSchemaAndTable($reference, $withDefaultSchema = null)
            {
                return parent::parseSchemaAndTable($reference, $withDefaultSchema ?? true);
            }
        };
    }

    protected function getDefaultQueryGrammar()
    {
        return new SqlServerSchemaQueryGrammar($this);
    }

    protected function getDefaultSchemaGrammar()
    {
        return new SqlServerSchemaDdlGrammar($this);
    }
}
