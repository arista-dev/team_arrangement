<?php

namespace Tests\Feature;

use App\Models\ArrangementLock;
use App\Models\AssignmentTemporary;
use App\Models\CurrentAssignment;
use App\Models\Karyawan;
use App\Models\LogAssignment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArrangementTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private User $a;
    private User $b;
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = User::where('email', 'supervisor.a@kacafilm.test')->sole();
        $this->b = User::where('email', 'supervisor.b@kacafilm.test')->sole();
        $this->manager = User::where('email', 'manajer@kacafilm.test')->sole();
    }

    private function draft(User $user, array $override = [], string $code = 'KF-001')
    {
        return $this->actingAs($user)->putJson("/arrangement/drafts/{$code}", $override + [
            'location' => 'Gudang Bogor', 'status' => 'PRESENT', 'reason' => 'TRANSFER',
        ]);
    }

    private function live(string $code = 'KF-001'): array
    {
        $assignment = Karyawan::where('kode', $code)->sole()->assignment;

        return [$assignment->site->nama, $assignment->status_kehadiran];
    }

    public function test_seeded_user_can_log_in(): void
    {
        $this->post('/login', ['email' => $this->a->email, 'password' => 'password'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Live Arrangement');
    }

    public function test_full_batch_updates_live_data_and_writes_log(): void
    {
        $this->actingAs($this->a)->postJson('/arrangement/lock')->assertOk()->assertJsonPath('lock.mine', true);
        $this->draft($this->a)->assertOk()->assertJsonPath('drafts.KF-001.location', 'Gudang Bogor');
        $this->assertSame(['Site Jaksel', 'PRESENT'], $this->live());

        $this->postJson('/arrangement/apply')->assertOk()->assertJsonPath('applied.count', 1)->assertJsonPath('lock', null);

        $this->assertSame(['Gudang Bogor', 'PRESENT'], $this->live());
        $log = LogAssignment::latest('id')->first();
        $this->assertSame('Site Jaksel', $log->beforeSite->nama);
        $this->assertSame('Gudang Bogor', $log->afterSite->nama);
        $this->assertSame('TRANSFER', $log->after_alasan_mutasi);
        $this->assertSame('TRANSFER', CurrentAssignment::where('karyawan_id', $log->karyawan_id)->value('mutasi_type'));
        $this->assertDatabaseCount('assignment_temporary', 0);
    }

    public function test_only_one_writer_at_a_time(): void
    {
        $this->actingAs($this->a)->postJson('/arrangement/lock')->assertOk();
        $this->postJson('/arrangement/lock')->assertOk();   // pemilik yang sama: tidak error
        $this->assertDatabaseCount('arrangement_lock', 1);

        $this->actingAs($this->b)->postJson('/arrangement/lock')->assertConflict();
        $this->draft($this->b)->assertForbidden();
        $this->postJson('/arrangement/apply')->assertForbidden();
        $this->deleteJson('/arrangement/lock')->assertForbidden();
    }

    public function test_database_rejects_second_active_lock(): void
    {
        $row = ['started_at' => now(), 'last_activity_at' => now()];
        ArrangementLock::create($row + ['user_id' => $this->a->id]);
        $this->expectException(UniqueConstraintViolationException::class);
        ArrangementLock::create($row + ['user_id' => $this->b->id]);
    }

    public function test_draft_equal_to_live_is_removed_and_empty_batch_is_rejected(): void
    {
        $this->actingAs($this->a)->postJson('/arrangement/lock');
        $this->draft($this->a);
        $this->draft($this->a, ['location' => 'Site Jaksel'])->assertOk();
        $this->assertDatabaseCount('assignment_temporary', 0);
        $this->postJson('/arrangement/apply')->assertUnprocessable();
    }

    public function test_discard_drops_drafts_without_touching_live_data(): void
    {
        $this->actingAs($this->a)->postJson('/arrangement/lock');
        $this->draft($this->a);
        $this->deleteJson('/arrangement/lock')->assertOk()->assertJsonPath('lock', null);
        $this->assertDatabaseCount('assignment_temporary', 0);
        $this->assertSame(['Site Jaksel', 'PRESENT'], $this->live());
    }

    public function test_only_manager_can_force_release(): void
    {
        $this->actingAs($this->a)->postJson('/arrangement/lock');
        $this->actingAs($this->b)->postJson('/arrangement/lock/force-release')->assertForbidden();
        $this->actingAs($this->manager)->postJson('/arrangement/lock/force-release')
            ->assertOk()->assertJsonPath('released_owner', 'Supervisor A')->assertJsonPath('lock', null);
        $this->getJson('/arrangement/state')->assertJsonPath('logs.0.type', 'FORCE_RELEASED')->assertJsonPath('logs.0.actor', 'Manajer');
    }

    public function test_idle_lock_can_be_taken_over_and_is_logged(): void
    {
        $this->actingAs($this->a)->postJson('/arrangement/lock');
        $this->travel(20)->minutes();
        $this->draft($this->a);                 // aktivitas memperpanjang lock
        $this->travel(20)->minutes();
        $this->actingAs($this->b)->postJson('/arrangement/lock')->assertConflict();

        $this->travel(11)->minutes();
        $this->getJson('/arrangement/state')->assertJsonPath('lock.expired', true);
        $this->postJson('/arrangement/lock')->assertOk()->assertJsonPath('lock.owner', 'Supervisor B');

        $this->assertDatabaseCount('assignment_temporary', 0);
        $this->getJson('/arrangement/state')->assertJsonPath('logs.0.type', 'EXPIRED')->assertJsonPath('logs.0.actor', 'Supervisor B');
        $this->assertDatabaseHas('arrangement_lock', ['user_id' => $this->a->id, 'release_reason' => 'EXPIRED']);
        $this->draft($this->a)->assertForbidden();
    }

    public function test_absence_reason_must_match_status(): void
    {
        $this->actingAs($this->a)->postJson('/arrangement/lock');
        $this->draft($this->a, ['reason' => 'SICK'])->assertJsonValidationErrors('reason');
        $this->draft($this->a, ['reason' => 'SICK', 'status' => 'SICK'])->assertOk();
    }

    public function test_times_and_batch_code_use_jakarta_time(): void
    {
        $this->travelTo('2026-12-21 23:30:00');     // UTC = 22 Des 06:30 WIB
        $this->actingAs($this->a)->postJson('/arrangement/lock')->assertJsonPath('lock.since', '06:30');
        $this->draft($this->a);
        $response = $this->postJson('/arrangement/apply')->assertJsonPath('applied.batch', 'batch-20262212-01');
        $this->assertStringEndsWith('06:30', $response->json('logs.0.timestamp'));
        $this->assertStringEndsWith('14:15', $response->json('logs.1.timestamp'));   // riwayat contoh
    }

    public function test_unchanged_state_returns_304(): void
    {
        $etag = $this->actingAs($this->a)->getJson('/arrangement/state')->assertOk()->headers->get('ETag');
        $this->getJson('/arrangement/state', ['If-None-Match' => $etag])->assertStatus(304);
        CurrentAssignment::first()->update(['status_kehadiran' => 'OFF']);
        $this->getJson('/arrangement/state', ['If-None-Match' => $etag])->assertOk();
    }

    public function test_draft_rows_share_one_batch_name_and_record_before_values(): void
    {
        $this->actingAs($this->a)->postJson('/arrangement/lock');
        $this->draft($this->a);
        $this->draft($this->a, [], 'KF-014');
        $this->assertCount(1, AssignmentTemporary::distinct()->pluck('batch_name'));

        $row = AssignmentTemporary::latest('id')->first();
        $this->assertSame(['Branch Bekasi', 'PERMIT', 'PERMIT'], [$row->beforeSite->nama, $row->before_status_kehadiran, $row->before_alasan_mutasi]);
        $this->assertSame($this->a->id, (int) $row->created_by);

        $this->postJson('/arrangement/apply')->assertJsonPath('applied.batch', $row->batch_name);
        $this->assertSame(2, LogAssignment::where('batch_name', $row->batch_name)->count());
    }

    public function test_user_without_role_can_only_view(): void
    {
        $viewer = User::factory()->create();
        $this->actingAs($viewer)->getJson('/arrangement/state')->assertOk()->assertJsonPath('me.can_lock', false);
        $this->postJson('/arrangement/lock')->assertForbidden();
        $this->get('/master')->assertForbidden();
    }

    public function test_deleted_user_cannot_log_in_and_loses_session(): void
    {
        $this->actingAs($this->b)->get('/')->assertOk();
        $this->post('/logout');
        $this->b->forceFill(['deleted' => true])->save();
        $this->post('/login', ['email' => $this->b->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
