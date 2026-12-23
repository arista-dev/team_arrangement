<?php

return [
    // Status kehadiran, alasan mutasi, dan tier disimpan di tabel standard_values.

    // Kode hak akses untuk tabel role_access
    'access' => [
        'arrangement.lock'          => 'Mulai sesi, menyusun draft, dan apply',
        'arrangement.force_release' => 'Mencabut paksa lock orang lain',
        'master.manage'             => 'Mengelola karyawan, site, dan pengguna',
    ],

    // Alasan ketidakhadiran hanya sah bila status barunya cocok (alasan => status wajib)
    'reason_requires_status' => [
        'SICK'   => 'SICK',
        'LEAVE'  => 'LEAVE',
        'PERMIT' => 'PERMIT',
    ],

    // Zona waktu tampilan & kode batch. Penyimpanan di database tetap UTC.
    'timezone'       => env('ARRANGEMENT_TIMEZONE', 'Asia/Jakarta'),
    'timezone_label' => env('ARRANGEMENT_TIMEZONE_LABEL', 'WIB'),

    // Lock tanpa aktivitas selama ini (menit) boleh diambil alih pengguna lain
    'lock_timeout_minutes' => (int) env('ARRANGEMENT_LOCK_TIMEOUT', 30),

    // Interval polling (detik) agar semua supervisor melihat status lock & sebaran terbaru
    'poll_seconds' => 5,

    // Jumlah baris log terbaru yang dikirim ke UI
    'log_limit' => 200,
];
