<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = User::where('email', 'manajer@kacafilm.test')->sole();
        $this->actingAs($this->manager);
    }

    private function import(string $csv)
    {
        return $this->post('/master/karyawan/import', ['file' => UploadedFile::fake()->createWithContent('t.csv', $csv)]);
    }

    public function test_only_manager_has_access(): void
    {
        $this->get('/master')->assertOk()->assertSee('KF-001');
        $this->get('/')->assertSee('Master Data</span>', false);

        $this->actingAs(User::where('email', 'supervisor.a@kacafilm.test')->sole());
        $this->get('/master')->assertForbidden();
        $this->post('/master/users', [])->assertForbidden();
        $this->get('/')->assertDontSee('Master Data</span>', false);
    }

    public function test_new_technician_appears_on_live_board(): void
    {
        $this->post('/master/karyawan', [
            'kode' => 'kf-019', 'nama' => 'Baru', 'tier' => 'JUNIOR', 'site_id' => Site::first()->id,
        ])->assertSessionHasNoErrors();
        $this->assertContains('KF-019', array_column($this->getJson('/arrangement/state')->json('technicians'), 'id'));
    }

    public function test_deactivating_removes_draft_and_hides_technician(): void
    {
        $this->postJson('/arrangement/lock');
        $draft = ['location' => 'Gudang Bogor', 'status' => 'PRESENT', 'reason' => 'TRANSFER'];
        $this->putJson('/arrangement/drafts/KF-001', $draft)->assertOk();

        $tech = Karyawan::where('kode', 'KF-001')->sole();
        $this->put("/master/karyawan/{$tech->id}", ['nama' => $tech->nama, 'tier' => $tech->tier]);

        $this->assertDatabaseCount('assignment_temporary', 0);
        $this->assertNotContains('KF-001', array_column($this->getJson('/arrangement/state')->json('technicians'), 'id'));
        $this->putJson('/arrangement/drafts/KF-001', $draft)->assertNotFound();

        // kodenya tidak bisa dipakai orang lain, dan karyawan bisa diaktifkan kembali
        $this->import("kode,nama,tier,site\nKF-001,X,JUNIOR,Site Jaksel\n")->assertSessionHasErrors('file');
        $this->put("/master/karyawan/{$tech->id}", ['nama' => $tech->nama, 'tier' => $tech->tier, 'aktif' => '1'])->assertSessionHasNoErrors();
        $this->assertContains('KF-001', array_column($this->getJson('/arrangement/state')->json('technicians'), 'id'));
    }

    public function test_import_creates_and_updates_without_moving_existing_technicians(): void
    {
        $this->import("\xEF\xBB\xBFkode;nama;tier;site\r\nKF-001;Budi S.;senior;Gudang Bogor\r\nKF-100;Joko;JUNIOR;gudang bogor\r\n")
            ->assertSessionHasNoErrors();

        $budi = Karyawan::where('kode', 'KF-001')->sole();
        $this->assertSame(['Budi S.', 'SENIOR', 'Site Jaksel'], [$budi->nama, $budi->tier, $budi->assignment->site->nama]);
        $this->assertSame('Gudang Bogor', Karyawan::where('kode', 'KF-100')->sole()->assignment->site->nama);
    }

    public function test_import_with_one_bad_row_saves_nothing(): void
    {
        $this->import("kode,nama,tier,site\nKF-100,Joko,JUNIOR,Gudang Bogor\nKF-101,Tono,JUNIOR,Mars\n")->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('karyawan', ['kode' => 'KF-100']);
        $this->import("nama,kode\nx,y\n")->assertSessionHasErrors('file');
    }

    public function test_site_in_use_cannot_be_deleted(): void
    {
        $this->delete('/master/site/' . Site::first()->id)->assertSessionHasErrors('site');
        $empty = Site::create(['nama' => 'Kosong', 'sequence' => 9]);
        $this->delete("/master/site/{$empty->id}")->assertSessionHasNoErrors();
        $this->assertTrue($empty->refresh()->deleted);
        $this->post('/master/site', ['nama' => 'Kosong', 'sequence' => 9])->assertSessionHasNoErrors();
    }

    public function test_user_management(): void
    {
        [$supervisor, $manajer] = [Role::where('nama', 'Supervisor')->value('id'), Role::where('nama', 'Manajer')->value('id')];
        $this->post('/master/users', ['username' => 'C', 'email' => 'c@x.test', 'role_ids' => [$supervisor], 'password' => 'rahasia123'])->assertSessionHasNoErrors();
        $user = User::where('email', 'c@x.test')->sole();
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertFalse($user->hasAccess('master.manage'));

        $form = ['username' => 'C2', 'email' => 'c@x.test', 'role_ids' => [$manajer], 'aktif' => '1'];
        $this->put("/master/users/{$user->id}", $form + ['password' => ''])->assertSessionHasNoErrors();
        $user = User::findOrFail($user->id);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertTrue($user->hasAccess('master.manage'));

        $this->put("/master/users/{$user->id}", $form + ['password' => 'gantibaru1']);
        $this->assertTrue(Hash::check('gantibaru1', $user->refresh()->password));

        unset($form['aktif']);
        $this->put("/master/users/{$user->id}", $form)->assertSessionHasNoErrors();
        $this->assertNull(User::find($user->id));
        $this->get('/master')->assertSee('c@x.test');

        $self = ['username' => 'M', 'email' => 'm@x.test', 'aktif' => '1'];
        $this->put("/master/users/{$this->manager->id}", $self + ['role_ids' => [$supervisor]])->assertSessionHasErrors('role_ids');
        $this->put("/master/users/{$this->manager->id}", $self + ['role_ids' => [$manajer]])->assertSessionHasNoErrors();
    }
}
