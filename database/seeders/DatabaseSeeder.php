<?php

namespace Database\Seeders;

use App\Models\CurrentAssignment;
use App\Models\Karyawan;
use App\Models\LogAssignment;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ReferenceSeeder::class);

        // Akun dummy berpassword "password" tidak boleh masuk ke database sungguhan
        $isDummyDatabase = app()->environment('testing')
            || (app()->environment('local') && DB::getDriverName() === 'sqlite');

        if (! $isDummyDatabase) {
            $this->command?->warn('Bukan database dummy (SQLite lokal): hanya data acuan yang diisi.');

            return;
        }
        if (User::withDeleted()->exists() || Karyawan::withDeleted()->exists()) {
            $this->command?->warn('Database sudah berisi data; data dummy dilewati.');

            return;
        }

        DB::transaction(fn () => $this->seedDummy());
    }

    private function seedDummy(): void
    {
        // --- Pengguna (password semua: "password") ---
        $users = [];
        foreach ([
            ['Supervisor A', 'supervisor.a@kacafilm.test', 'Supervisor'],
            ['Supervisor B', 'supervisor.b@kacafilm.test', 'Supervisor'],
            ['Manajer',      'manajer@kacafilm.test',      'Manajer'],
        ] as [$username, $email, $role]) {
            $users[$username] = User::create(['username' => $username, 'email' => $email, 'password' => 'password']);
            $users[$username]->roles()->attach(Role::where('nama', $role)->sole());
        }

        // --- Site ---
        $sites = [];
        foreach (['Site Jaksel', 'Gudang Bogor', 'Branch Bekasi', 'Standby / Pool'] as $i => $nama) {
            $sites[$nama] = Site::create(['nama' => $nama, 'sequence' => $i + 1])->id;
        }

        // --- Karyawan + posisi live awal ---
        $karyawan = [];
        foreach ([
            ['KF-001', 'Budi Santoso',   'LEADER', 'Site Jaksel',    'PRESENT'],
            ['KF-002', 'Andi Wijaya',    'SENIOR', 'Site Jaksel',    'PRESENT'],
            ['KF-003', 'Rizky Pratama',  'JUNIOR', 'Site Jaksel',    'PRESENT'],
            ['KF-004', 'Dedi Kurniawan', 'SENIOR', 'Site Jaksel',    'PRESENT'],
            ['KF-005', 'Fajar Nugroho',  'JUNIOR', 'Site Jaksel',    'SICK'],
            ['KF-006', 'Hendra Saputra', 'LEADER', 'Gudang Bogor',   'PRESENT'],
            ['KF-007', 'Agus Setiawan',  'SENIOR', 'Gudang Bogor',   'PRESENT'],
            ['KF-008', 'Ilham Ramadhan', 'JUNIOR', 'Gudang Bogor',   'PRESENT'],
            ['KF-009', 'Taufik Hidayat', 'SENIOR', 'Gudang Bogor',   'PRESENT'],
            ['KF-010', 'Yusuf Maulana',  'JUNIOR', 'Gudang Bogor',   'LEAVE'],
            ['KF-011', 'Eko Prasetyo',   'LEADER', 'Branch Bekasi',  'PRESENT'],
            ['KF-012', 'Wahyu Hidayat',  'SENIOR', 'Branch Bekasi',  'PRESENT'],
            ['KF-013', 'Dimas Aditya',   'JUNIOR', 'Branch Bekasi',  'PRESENT'],
            ['KF-014', 'Reza Pahlevi',   'JUNIOR', 'Branch Bekasi',  'PERMIT'],
            ['KF-015', 'Surya Darmawan', 'SENIOR', 'Standby / Pool', 'PRESENT'],
            ['KF-016', 'Gilang Permana', 'JUNIOR', 'Standby / Pool', 'PRESENT'],
            ['KF-017', 'Bagus Triyanto', 'JUNIOR', 'Standby / Pool', 'OFF'],
            ['KF-018', 'Rendi Gunawan',  'JUNIOR', 'Standby / Pool', 'PRESENT'],
        ] as [$kode, $nama, $tier, $site, $status]) {
            $karyawan[$kode] = Karyawan::create(['kode' => $kode, 'nama' => $nama, 'tier' => $tier])->id;
            CurrentAssignment::create([
                'karyawan_id'      => $karyawan[$kode],
                'site_id'          => $sites[$site],
                'status_kehadiran' => $status,
            ]);
        }

        // --- Riwayat contoh (jam WIB, urut lama ke baru) ---
        foreach ([
            ['2026-12-19 08:02:00', 'batch-20261912-01', 'KF-014', 'Branch Bekasi',  'PRESENT', 'Branch Bekasi', 'PERMIT',  'PERMIT',   'Supervisor B'],
            ['2026-12-19 14:15:00', 'batch-20261912-02', 'KF-004', 'Standby / Pool', 'PRESENT', 'Site Jaksel',   'PRESENT', 'TRANSFER', 'Supervisor A'],
            ['2026-12-19 14:15:00', 'batch-20261912-02', 'KF-005', 'Site Jaksel',    'PRESENT', 'Site Jaksel',   'SICK',    'SICK',     'Supervisor A'],
        ] as [$at, $batch, $kode, $beforeSite, $beforeStatus, $afterSite, $afterStatus, $alasan, $actor]) {
            LogAssignment::create([
                'batch_name'              => $batch,
                'karyawan_id'             => $karyawan[$kode],
                'before_site_id'          => $sites[$beforeSite],
                'after_site_id'           => $sites[$afterSite],
                'before_status_kehadiran' => $beforeStatus,
                'after_status_kehadiran'  => $afterStatus,
                'after_alasan_mutasi'     => $alasan,
                'created_at'              => Carbon::parse($at, config('arrangement.timezone'))->utc(),
                'created_by'              => $users[$actor]->id,
            ]);
            CurrentAssignment::where('karyawan_id', $karyawan[$kode])->update(['mutasi_type' => $alasan]);
        }
    }
}
