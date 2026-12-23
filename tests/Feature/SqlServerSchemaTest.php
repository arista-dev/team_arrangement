<?php

namespace Tests\Feature;

use App\Database\SqlServerSchemaConnection;
use App\Models\Site;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Memeriksa SQL yang dihasilkan untuk SQL Server, tanpa membutuhkan server. */
class SqlServerSchemaTest extends TestCase
{
    private SqlServerSchemaConnection $connection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new SqlServerSchemaConnection(DB::connection()->getPdo(), 'db', '', ['schema' => 'tx']);
    }

    public function test_queries_are_qualified_with_schema(): void
    {
        $this->assertSame(
            'select [site].[nama] from [tx].[site] inner join [tx].[karyawan] as [k] on [k].[id] = [site].[id]',
            $this->connection->table('site')->join('karyawan as k', 'k.id', '=', 'site.id')->select('site.nama')->toSql(),
        );
        $this->assertStringContainsString("N'tx.site'", $this->connection->getSchemaBuilder()->getConnection()->getSchemaGrammar()
            ->compileTableExists(...$this->connection->getSchemaBuilder()->parseSchemaAndTable('site')));
    }

    public function test_migration_sql_is_qualified_and_avoids_restrict(): void
    {
        $sql = collect($this->connection->pretend(function () {
            $this->connection->getSchemaBuilder()->create('contoh', function (Blueprint $table) {
                $table->id();
                $table->foreignId('site_id')->constrained('site')->restrictOnDelete();
            });
        }))->pluck('query')->implode("\n");

        $this->assertStringContainsString('create table "tx"."contoh"', $sql);
        $this->assertStringContainsString('references "tx"."site" ("id") on delete no action', $sql);
        $this->assertStringNotContainsString('restrict', $sql);
    }

    public function test_provider_registers_the_connection(): void
    {
        config(['database.connections.sqlsrv.schema' => 'tx']);
        $connection = DB::connection('sqlsrv');   // belum membuka koneksi
        $this->assertInstanceOf(SqlServerSchemaConnection::class, $connection);
        $this->assertStringContainsString('from [tx].[site]', Site::on('sqlsrv')->toSql());
    }
}
