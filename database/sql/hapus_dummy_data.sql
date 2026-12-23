/*
  HAPUS DATA DUMMY - Live Arrangement (SQL Server, database O_API_BKL, schema tx)

  Menghapus PERMANEN: pengguna @kacafilm.test, site "(DUMMY)", karyawan DMY-xxx,
  beserta posisi, draft, riwayat, lock, dan sesi login miliknya.
  Tidak menghapus: tabel, data acuan (standard_values, role, role_access), dan data asli.

  Bila data asli sudah terhubung ke data dummy, skrip berhenti tanpa menghapus apa pun.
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

    IF EXISTS (SELECT 1 FROM tx.current_assignment WHERE karyawan_id NOT IN (SELECT id FROM tx.karyawan WHERE kode LIKE N'DMY-%') AND site_id IN (SELECT id FROM tx.site WHERE nama LIKE N'%(DUMMY)'))
       OR EXISTS (SELECT 1 FROM tx.assignment_temporary WHERE karyawan_id NOT IN (SELECT id FROM tx.karyawan WHERE kode LIKE N'DMY-%') AND created_by NOT IN (SELECT id FROM tx.users WHERE email LIKE N'%@kacafilm.test')
                  AND (before_site_id IN (SELECT id FROM tx.site WHERE nama LIKE N'%(DUMMY)') OR after_site_id IN (SELECT id FROM tx.site WHERE nama LIKE N'%(DUMMY)')))
       OR EXISTS (SELECT 1 FROM tx.log_assignment WHERE karyawan_id NOT IN (SELECT id FROM tx.karyawan WHERE kode LIKE N'DMY-%')
                  AND (created_by IN (SELECT id FROM tx.users WHERE email LIKE N'%@kacafilm.test') OR before_site_id IN (SELECT id FROM tx.site WHERE nama LIKE N'%(DUMMY)') OR after_site_id IN (SELECT id FROM tx.site WHERE nama LIKE N'%(DUMMY)')))
        THROW 50005, N'Ada karyawan asli yang memakai site dummy atau diubah oleh akun dummy. Tidak ada yang dihapus.', 1;

    BEGIN TRANSACTION;

    DELETE FROM tx.assignment_temporary WHERE karyawan_id IN (SELECT id FROM tx.karyawan WHERE kode LIKE N'DMY-%') OR created_by IN (SELECT id FROM tx.users WHERE email LIKE N'%@kacafilm.test');
    DELETE FROM tx.log_assignment WHERE karyawan_id IN (SELECT id FROM tx.karyawan WHERE kode LIKE N'DMY-%');
    DELETE FROM tx.current_assignment WHERE karyawan_id IN (SELECT id FROM tx.karyawan WHERE kode LIKE N'DMY-%');
    DELETE FROM tx.karyawan WHERE kode LIKE N'DMY-%';
    DELETE FROM tx.arrangement_lock WHERE user_id IN (SELECT id FROM tx.users WHERE email LIKE N'%@kacafilm.test');
    DELETE FROM tx.sessions WHERE user_id IN (SELECT id FROM tx.users WHERE email LIKE N'%@kacafilm.test');
    DELETE FROM tx.user_role WHERE user_id IN (SELECT id FROM tx.users WHERE email LIKE N'%@kacafilm.test');
    DELETE FROM tx.users WHERE email LIKE N'%@kacafilm.test';
    DELETE FROM tx.site WHERE nama LIKE N'%(DUMMY)';

    COMMIT TRANSACTION;

    SELECT N'Data dummy sudah dihapus' AS hasil;
END TRY
BEGIN CATCH
    IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
    THROW;
END CATCH;
