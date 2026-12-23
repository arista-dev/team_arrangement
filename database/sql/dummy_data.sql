/*
  DATA DUMMY - Live Arrangement (SQL Server, database O_API_BKL, schema tx)

  Isi     : 3 pengguna, 4 site, 18 karyawan beserta posisinya, 3 riwayat,
            dan data acuan (status, alasan, tier, role) bila belum ada.
  Penanda : site berakhiran "(DUMMY)", kode karyawan DMY-xxx, email @kacafilm.test
  Hapus   : jalankan hapus_dummy_data.sql

  Login uji coba (password sama untuk ketiganya): KacaFilm-UjiCoba-2612
    manajer@kacafilm.test | supervisor.a@kacafilm.test | supervisor.b@kacafilm.test

  Aman dijalankan ulang: bila dummy sudah ada, skrip berhenti tanpa mengubah apa pun.
  Semua perubahan dalam satu transaksi: bila satu langkah gagal, semuanya dibatalkan.
*/
SET NOCOUNT ON;
SET XACT_ABORT ON;
-- Wajib untuk tabel yang punya filtered index
SET QUOTED_IDENTIFIER ON;
SET ANSI_NULLS ON;
SET ANSI_PADDING ON;
SET ANSI_WARNINGS ON;
SET ARITHABORT ON;
SET CONCAT_NULL_YIELDS_NULL ON;
SET NUMERIC_ROUNDABORT OFF;

BEGIN TRY
    IF DB_NAME() <> N'O_API_BKL'
        THROW 50001, N'Database aktif bukan O_API_BKL. Pilih database yang benar lalu ulangi.', 1;

    -- Bukti bahwa tabel di schema tx memang milik aplikasi Live Arrangement
    IF OBJECT_ID(N'tx.live_arrangement_migrations', N'U') IS NULL
       OR OBJECT_ID(N'tx.arrangement_lock', N'U') IS NULL
        THROW 50002, N'Tabel Live Arrangement belum ada di schema tx. Jalankan php artisan migrate terlebih dahulu.', 1;

    IF EXISTS (SELECT 1 FROM tx.karyawan WHERE kode LIKE N'DMY-%')
       OR EXISTS (SELECT 1 FROM tx.users WHERE email LIKE N'%@kacafilm.test')
       OR EXISTS (SELECT 1 FROM tx.site WHERE nama LIKE N'%(DUMMY)')
        THROW 50003, N'Data dummy sudah ada. Jalankan hapus_dummy_data.sql dulu bila ingin mengisi ulang.', 1;

    BEGIN TRANSACTION;

    -- 1. Data acuan: hanya menambah yang belum ada
    INSERT INTO tx.standard_values ([key], [value], label, deleted)
    SELECT v.k, v.val, v.label, 0
    FROM (VALUES
        (1, N'status_kehadiran', N'PRESENT', N'Hadir / Bertugas'),
        (2, N'status_kehadiran', N'SICK', N'Sakit'),
        (3, N'status_kehadiran', N'LEAVE', N'Cuti'),
        (4, N'status_kehadiran', N'PERMIT', N'Izin Keluar'),
        (5, N'status_kehadiran', N'OFF', N'Libur / Off'),
        (6, N'alasan_mutasi', N'TRANSFER', N'Rotasi / Pindah Lokasi'),
        (7, N'alasan_mutasi', N'SICK', N'Sakit Mendadak / Lanjutan'),
        (8, N'alasan_mutasi', N'LEAVE', N'Cuti Terjadwal'),
        (9, N'alasan_mutasi', N'PERMIT', N'Izin Keperluan'),
        (10, N'alasan_mutasi', N'INCIDENT', N'Insiden Lapangan'),
        (11, N'alasan_mutasi', N'RECALL', N'Penarikan Kembali'),
        (12, N'tier', N'LEADER', N'LEADER'),
        (13, N'tier', N'SENIOR', N'SENIOR'),
        (14, N'tier', N'JUNIOR', N'JUNIOR')
    ) AS v (urut, k, val, label)
    WHERE NOT EXISTS (SELECT 1 FROM tx.standard_values s WHERE s.[key] = v.k AND s.[value] = v.val)
    ORDER BY v.urut;

    INSERT INTO tx.role (nama, deleted)
    SELECT v.nama, 0
    FROM (VALUES (1, N'Supervisor'), (2, N'Manajer')) AS v (urut, nama)
    WHERE NOT EXISTS (SELECT 1 FROM tx.role r WHERE r.nama = v.nama)
    ORDER BY v.urut;

    INSERT INTO tx.role_access (role_id, access, deleted)
    SELECT r.id, v.access, 0
    FROM (VALUES
        (N'Supervisor', N'arrangement.lock'),
        (N'Manajer', N'arrangement.lock'),
        (N'Manajer', N'arrangement.force_release'),
        (N'Manajer', N'master.manage')
    ) AS v (nama, access)
    JOIN tx.role r ON r.nama = v.nama AND r.deleted = 0
    WHERE NOT EXISTS (SELECT 1 FROM tx.role_access a WHERE a.role_id = r.id AND a.access = v.access);

    -- 2. Pengguna dan role-nya (password berupa hash bcrypt)
    INSERT INTO tx.users (username, email, password, deleted)
    SELECT v.username, v.email, N'$2y$12$niZu3Wbl0LvjERZxk38Nc.I.OxykH7SQ/vH3QyYcGXJqBqKe2dPr2', 0
    FROM (VALUES
        (N'Dummy Supervisor A', N'supervisor.a@kacafilm.test'),
        (N'Dummy Supervisor B', N'supervisor.b@kacafilm.test'),
        (N'Dummy Manajer', N'manajer@kacafilm.test')
    ) AS v (username, email);

    INSERT INTO tx.user_role (user_id, role_id)
    SELECT u.id, r.id
    FROM (VALUES
        (N'supervisor.a@kacafilm.test', N'Supervisor'),
        (N'supervisor.b@kacafilm.test', N'Supervisor'),
        (N'manajer@kacafilm.test', N'Manajer')
    ) AS v (email, nama)
    JOIN tx.users u ON u.email = v.email
    JOIN tx.role r ON r.nama = v.nama AND r.deleted = 0;

    -- 3. Site
    INSERT INTO tx.site (nama, sequence, deleted)
    SELECT v.nama, v.urut, 0
    FROM (VALUES
        (N'Site Jaksel (DUMMY)', 901),
        (N'Gudang Bogor (DUMMY)', 902),
        (N'Branch Bekasi (DUMMY)', 903),
        (N'Standby / Pool (DUMMY)', 904)
    ) AS v (nama, urut);

    -- 4. Karyawan
    INSERT INTO tx.karyawan (kode, nama, tier, deleted)
    SELECT v.kode, v.nama, v.tier, 0
    FROM (VALUES
        (N'DMY-001', N'Budi Santoso', N'LEADER'),
        (N'DMY-002', N'Andi Wijaya', N'SENIOR'),
        (N'DMY-003', N'Rizky Pratama', N'JUNIOR'),
        (N'DMY-004', N'Dedi Kurniawan', N'SENIOR'),
        (N'DMY-005', N'Fajar Nugroho', N'JUNIOR'),
        (N'DMY-006', N'Hendra Saputra', N'LEADER'),
        (N'DMY-007', N'Agus Setiawan', N'SENIOR'),
        (N'DMY-008', N'Ilham Ramadhan', N'JUNIOR'),
        (N'DMY-009', N'Taufik Hidayat', N'SENIOR'),
        (N'DMY-010', N'Yusuf Maulana', N'JUNIOR'),
        (N'DMY-011', N'Eko Prasetyo', N'LEADER'),
        (N'DMY-012', N'Wahyu Hidayat', N'SENIOR'),
        (N'DMY-013', N'Dimas Aditya', N'JUNIOR'),
        (N'DMY-014', N'Reza Pahlevi', N'JUNIOR'),
        (N'DMY-015', N'Surya Darmawan', N'SENIOR'),
        (N'DMY-016', N'Gilang Permana', N'JUNIOR'),
        (N'DMY-017', N'Bagus Triyanto', N'JUNIOR'),
        (N'DMY-018', N'Rendi Gunawan', N'JUNIOR')
    ) AS v (kode, nama, tier)
    ORDER BY v.kode;

    -- 5. Posisi dan status saat ini
    INSERT INTO tx.current_assignment (karyawan_id, site_id, status_kehadiran, mutasi_type, updated_at)
    SELECT k.id, s.id, v.status, v.alasan, GETUTCDATE()
    FROM (VALUES
        (N'DMY-001', N'Site Jaksel (DUMMY)', N'PRESENT', NULL),
        (N'DMY-002', N'Site Jaksel (DUMMY)', N'PRESENT', NULL),
        (N'DMY-003', N'Site Jaksel (DUMMY)', N'PRESENT', NULL),
        (N'DMY-004', N'Site Jaksel (DUMMY)', N'PRESENT', N'TRANSFER'),
        (N'DMY-005', N'Site Jaksel (DUMMY)', N'SICK', N'SICK'),
        (N'DMY-006', N'Gudang Bogor (DUMMY)', N'PRESENT', NULL),
        (N'DMY-007', N'Gudang Bogor (DUMMY)', N'PRESENT', NULL),
        (N'DMY-008', N'Gudang Bogor (DUMMY)', N'PRESENT', NULL),
        (N'DMY-009', N'Gudang Bogor (DUMMY)', N'PRESENT', NULL),
        (N'DMY-010', N'Gudang Bogor (DUMMY)', N'LEAVE', NULL),
        (N'DMY-011', N'Branch Bekasi (DUMMY)', N'PRESENT', NULL),
        (N'DMY-012', N'Branch Bekasi (DUMMY)', N'PRESENT', NULL),
        (N'DMY-013', N'Branch Bekasi (DUMMY)', N'PRESENT', NULL),
        (N'DMY-014', N'Branch Bekasi (DUMMY)', N'PERMIT', N'PERMIT'),
        (N'DMY-015', N'Standby / Pool (DUMMY)', N'PRESENT', NULL),
        (N'DMY-016', N'Standby / Pool (DUMMY)', N'PRESENT', NULL),
        (N'DMY-017', N'Standby / Pool (DUMMY)', N'OFF', NULL),
        (N'DMY-018', N'Standby / Pool (DUMMY)', N'PRESENT', NULL)
    ) AS v (kode, nama_site, status, alasan)
    JOIN tx.karyawan k ON k.kode = v.kode
    JOIN tx.site s ON s.nama = v.nama_site;

    -- 6. Riwayat contoh (created_at dalam UTC; tampil sebagai WIB di aplikasi)
    INSERT INTO tx.log_assignment
        (batch_name, karyawan_id, before_site_id, after_site_id, before_status_kehadiran,
         after_status_kehadiran, before_alasan_mutasi, after_alasan_mutasi, created_at, created_by)
    SELECT v.batch, k.id, sb.id, sa.id, v.status_lama, v.status_baru, NULL, v.alasan, CAST(v.waktu AS datetime), u.id
    FROM (VALUES
        (1, N'2026-12-19T01:02:00', N'batch-20261912-01', N'DMY-014', N'Branch Bekasi (DUMMY)', N'PRESENT', N'Branch Bekasi (DUMMY)', N'PERMIT', N'PERMIT', N'supervisor.b@kacafilm.test'),
        (2, N'2026-12-19T07:15:00', N'batch-20261912-02', N'DMY-004', N'Standby / Pool (DUMMY)', N'PRESENT', N'Site Jaksel (DUMMY)', N'PRESENT', N'TRANSFER', N'supervisor.a@kacafilm.test'),
        (3, N'2026-12-19T07:15:00', N'batch-20261912-02', N'DMY-005', N'Site Jaksel (DUMMY)', N'PRESENT', N'Site Jaksel (DUMMY)', N'SICK', N'SICK', N'supervisor.a@kacafilm.test')
    ) AS v (urut, waktu, batch, kode, site_lama, status_lama, site_baru, status_baru, alasan, email)
    JOIN tx.karyawan k ON k.kode = v.kode
    JOIN tx.site sb ON sb.nama = v.site_lama
    JOIN tx.site sa ON sa.nama = v.site_baru
    JOIN tx.users u ON u.email = v.email
    ORDER BY v.urut;

    -- 7. Pastikan jumlahnya tepat sebelum disimpan
    IF (SELECT COUNT(*) FROM tx.current_assignment a JOIN tx.karyawan k ON k.id = a.karyawan_id WHERE k.kode LIKE N'DMY-%') <> 18
       OR (SELECT COUNT(*) FROM tx.user_role ur JOIN tx.users u ON u.id = ur.user_id WHERE u.email LIKE N'%@kacafilm.test') <> 3
       OR (SELECT COUNT(*) FROM tx.log_assignment l JOIN tx.karyawan k ON k.id = l.karyawan_id WHERE k.kode LIKE N'DMY-%') <> 3
        THROW 50004, N'Jumlah data dummy tidak sesuai. Semua perubahan dibatalkan.', 1;

    COMMIT TRANSACTION;

    SELECT N'Berhasil' AS hasil, 3 AS pengguna, 4 AS site, 18 AS karyawan, 3 AS riwayat;
END TRY
BEGIN CATCH
    IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
    THROW;
END CATCH;
