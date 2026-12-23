<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\RoleAccess;
use App\Models\StandardValue;
use Illuminate\Database\Seeder;

/**
 * Data acuan yang wajib ada di semua lingkungan, termasuk produksi: nilai baku, role, hak akses.
 * Aman dijalankan berulang: hanya menambah yang belum ada, tidak menimpa atau menghidupkan
 * kembali baris yang sudah Anda ubah / hapus.
 */
class ReferenceSeeder extends Seeder
{
    private const VALUES = [
        StandardValue::STATUS_KEHADIRAN => [
            'PRESENT' => 'Hadir / Bertugas',
            'SICK'    => 'Sakit',
            'LEAVE'   => 'Cuti',
            'PERMIT'  => 'Izin Keluar',
            'OFF'     => 'Libur / Off',
        ],
        StandardValue::ALASAN_MUTASI => [
            'TRANSFER' => 'Rotasi / Pindah Lokasi',
            'SICK'     => 'Sakit Mendadak / Lanjutan',
            'LEAVE'    => 'Cuti Terjadwal',
            'PERMIT'   => 'Izin Keperluan',
            'INCIDENT' => 'Insiden Lapangan',
            'RECALL'   => 'Penarikan Kembali',
        ],
        StandardValue::TIER => [
            'LEADER' => 'LEADER',
            'SENIOR' => 'SENIOR',
            'JUNIOR' => 'JUNIOR',
        ],
    ];

    private const ROLES = [
        'Supervisor' => ['arrangement.lock'],
        'Manajer'    => ['arrangement.lock', 'arrangement.force_release', 'master.manage'],
    ];

    public function run(): void
    {
        foreach (self::VALUES as $key => $options) {
            foreach ($options as $value => $label) {
                StandardValue::withDeleted()->firstOrCreate(['key' => $key, 'value' => $value], ['label' => $label]);
            }
        }

        foreach (self::ROLES as $nama => $accesses) {
            $role = Role::withDeleted()->firstOrCreate(['nama' => $nama]);
            foreach ($accesses as $access) {
                RoleAccess::withDeleted()->firstOrCreate(['role_id' => $role->id, 'access' => $access]);
            }
        }
    }
}
