# Live Arrangement Teknisi Kaca Film

Aplikasi Laravel 13 untuk mengatur lokasi dan status kehadiran karyawan. Satu orang mengunci papan, menyusun draft, lalu menerapkan semua perubahan sekaligus.

## Menjalankan (database dummy SQLite)

Butuh PHP 8.3+ dan Composer. Tidak perlu `npm`: tampilan memakai Tabler dari CDN.

```sh
composer install
php artisan migrate:fresh --seed   # MENGHAPUS isi database, lalu mengisi data dummy
php artisan serve
```

Buka http://localhost:8000.

| Peran | Email | Password |
|---|---|---|
| Supervisor | supervisor.a@kacafilm.test | password |
| Supervisor | supervisor.b@kacafilm.test | password |
| Manajer | manajer@kacafilm.test | password |

Akun ini hanya untuk uji coba. Seeder menolak berjalan bila `APP_ENV=production`.

## Tes

```sh
php artisan test
```

Tes memakai SQLite di memori, jadi database Anda tidak tersentuh.

## Pengaturan `.env` (opsional)

| Kunci | Bawaan | Fungsi |
|---|---|---|
| `ARRANGEMENT_LOCK_TIMEOUT` | 30 | Menit tanpa perubahan sebelum lock boleh diambil alih |
| `ARRANGEMENT_TIMEZONE` | Asia/Jakarta | Zona waktu tampilan dan kode batch |
| `ARRANGEMENT_TIMEZONE_LABEL` | WIB | Label zona waktu |

Waktu di database disimpan dalam UTC, jadi biarkan `timezone` di `config/app.php` tetap `UTC`.

## Tabel utama

| Tabel | Isi |
|---|---|
| `current_assignment` | Posisi dan status live, satu baris per karyawan |
| `assignment_temporary` | Draft milik pemegang lock, dikosongkan saat lock dilepas |
| `log_assignment` | Riwayat perubahan, dikelompokkan per `batch_name` |
| `arrangement_lock` | Riwayat lock, termasuk pencabutan paksa dan pengambilalihan |
| `standard_values` | Pilihan status kehadiran, alasan mutasi, dan tier |
| `role`, `role_access`, `user_role` | Hak akses; kodenya ada di `config/arrangement.php` |

Baris dengan `deleted = true` disembunyikan dari aplikasi. Kode `PRESENT`, `SICK`, `LEAVE`, dan `PERMIT` di `standard_values` dipakai oleh aplikasi, jadi ubah labelnya saja.

## Import karyawan

Buka **Master Data → Import CSV**. Pemisah boleh koma atau titik koma.

```csv
kode,nama,tier,site
KF-019,Nama Karyawan,JUNIOR,Site Jaksel
```

Site harus sudah terdaftar. Bila satu baris salah, tidak ada yang disimpan.

## SQL Server di AWS (O_API_BKL, schema tx)

Butuh ekstensi PHP `pdo_sqlsrv` dan **Microsoft ODBC Driver 17 atau 18 for SQL Server**.

1. Siapkan akses AWS. Di komputer lokal dipakai profile `adms-prod-dev`.
2. Atur `.env`. Host, database, dan password diambil dari Secrets Manager oleh `AppServiceProvider`.

   ```
   DB_CONNECTION=sqlsrv
   DB_TRUST_SERVER_CERTIFICATE=true
   ```

   Baris kedua dibutuhkan karena host di secret berupa alamat IP, sehingga sertifikatnya tidak bisa dicocokkan. Koneksi tetap terenkripsi, tetapi identitas server tidak diperiksa.
3. Jalankan `php artisan arrangement:check-db`. Perintah ini hanya membaca: memeriksa schema, izin, dan tabel bentrok. Jangan lanjut bila hasilnya bukan "AMAN".
4. Jalankan `php artisan migrate`, lalu `php artisan db:seed --class=ReferenceSeeder`.
5. Buat akun Manajer pertama lewat `php artisan tinker`:

```php
$u = App\Models\User::create(['username' => '...', 'email' => '...', 'password' => '...']);
$u->roles()->attach(App\Models\Role::where('nama', 'Manajer')->sole());
```

Semua tabel dibuat dan dibaca di schema `tx` (ubah lewat `DB_SCHEMA`; kodenya di `app/Database`). Schema harus sudah ada; migrasi tidak membuatnya. Catatan migrasi disimpan di `live_arrangement_migrations`.

Query mentah (`DB::statement`, `DB::select`) tidak otomatis diberi schema, jadi tulis `tx.nama_tabel` sendiri.

Selama memakai SQL Server atau PostgreSQL, `migrate:fresh`, `migrate:rollback`, dan `db:wipe` diblokir agar database bersama tidak terhapus. PostgreSQL juga didukung dengan `DB_CONNECTION=pgsql`.

## Produksi

- MySQL/MariaDB tidak didukung karena skema memakai partial unique index.
- Arahkan DocumentRoot ke folder `public/`.
- Set `APP_ENV=production` dan `APP_DEBUG=false`. URL otomatis dipaksa ke `https`.
