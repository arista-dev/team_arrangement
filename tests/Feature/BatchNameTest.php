<?php

namespace Tests\Feature;

use App\Models\AssignmentTemporary;
use App\Models\LogAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BatchNameTest extends TestCase
{
    use RefreshDatabase;

    private array $row;

    protected function setUp(): void
    {
        parent::setUp();
        $site = DB::table('site')->insertGetId(['nama' => 'Site A']);
        $this->row = [
            'karyawan_id' => DB::table('karyawan')->insertGetId(['kode' => 'TES-001', 'nama' => 'Budi']),
            'created_by' => DB::table('users')->insertGetId(['username' => 'a', 'email' => 'a@x.test', 'password' => 'x']),
            'before_site_id' => $site,
            'after_site_id' => $site,
            'before_status_kehadiran' => 'PRESENT',
            'after_status_kehadiran' => 'SICK',
            'after_alasan_mutasi' => 'SICK',
        ];
        $this->travelTo('2026-12-22 03:00:00');   // UTC = 10:00 WIB
    }

    private function log(string $batch): void
    {
        LogAssignment::create($this->row + ['batch_name' => $batch]);
    }

    public function test_number_increments_per_batch_not_per_row(): void
    {
        $this->assertSame('batch-20262212-01', $first = LogAssignment::nextBatchName());
        $this->log($first);
        $this->log($first);     // baris kedua di batch yang sama
        $this->assertSame('batch-20262212-02', $second = LogAssignment::nextBatchName());
        $this->log($second);
        $this->assertSame('batch-20262212-03', LogAssignment::nextBatchName());
    }

    public function test_drafts_do_not_consume_a_number(): void
    {
        AssignmentTemporary::create($this->row + ['batch_name' => LogAssignment::nextBatchName()]);
        $this->assertSame('batch-20262212-01', LogAssignment::nextBatchName());
    }

    public function test_number_restarts_at_midnight_jakarta(): void
    {
        $this->log('batch-20262212-01');
        $this->travelTo('2026-12-22 16:59:00');   // 23:59 WIB
        $this->assertSame('batch-20262212-02', LogAssignment::nextBatchName());
        $this->travelTo('2026-12-22 17:00:00');   // 00:00 WIB, 23 Desember
        $this->assertSame('batch-20262312-01', LogAssignment::nextBatchName());
    }

    public function test_number_continues_past_99(): void
    {
        $this->log('batch-20262212-99');
        $this->log('batch-20262212-100');
        $this->assertSame('batch-20262212-101', LogAssignment::nextBatchName());
    }
}
