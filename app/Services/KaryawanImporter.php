<?php

namespace App\Services;

use App\Models\CurrentAssignment;
use App\Models\Karyawan;
use App\Models\Site;
use App\Models\StandardValue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Import karyawan dari CSV berkolom: kode, nama, tier, site (pemisah koma atau titik koma).
 *  - Kode baru      : karyawan dibuat di site tersebut dengan status PRESENT
 *  - Kode sudah ada : hanya nama & tier yang diperbarui; site tetap lewat arrangement
 * Semua baris divalidasi dulu. Satu baris salah = tidak ada yang disimpan.
 */
class KaryawanImporter
{
    public const CODE_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]*$/';

    private const COLUMNS = ['kode', 'nama', 'tier', 'site'];

    /** @return array{created: int, updated: int} */
    public function import(string $csv): array
    {
        $rows = $this->parse($csv);

        return DB::transaction(function () use ($rows) {
            $existing = Karyawan::withDeleted()->whereIn('kode', array_column($rows, 'kode'))->get()->keyBy('kode');

            if ($inactive = $existing->where('deleted', true)->keys()->all()) {
                $this->fail(['Kode milik karyawan nonaktif: ' . implode(', ', $inactive) . '. Aktifkan kembali lewat daftar karyawan.', 'Tidak ada data yang disimpan.']);
            }
            $created = 0;

            foreach ($rows as $row) {
                $values = ['nama' => $row['nama'], 'tier' => $row['tier']];

                if ($karyawan = $existing->get($row['kode'])) {
                    $karyawan->update($values);
                    continue;
                }

                $karyawan = Karyawan::create(['kode' => $row['kode']] + $values);
                CurrentAssignment::create([
                    'karyawan_id'      => $karyawan->id,
                    'site_id'          => $row['site_id'],
                    'status_kehadiran' => 'PRESENT',
                ]);
                $created++;
            }

            return ['created' => $created, 'updated' => count($rows) - $created];
        });
    }

    private function parse(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        if (! mb_check_encoding($csv, 'UTF-8')) {
            $csv = mb_convert_encoding($csv, 'UTF-8', 'Windows-1252');
        }

        $firstLine = strtok($csv, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, str_replace(["\r\n", "\r"], "\n", $csv));
        rewind($stream);

        $header = array_map(fn ($h) => Str::lower(trim((string) $h)), fgetcsv($stream, null, $delimiter, '"', '') ?: []);
        if ($missing = array_diff(self::COLUMNS, $header)) {
            $this->fail(['Kolom tidak ditemukan: ' . implode(', ', $missing) . '. Baris pertama harus: kode,nama,tier,site']);
        }

        $sites = Site::pluck('id', 'nama')->mapWithKeys(fn ($id, $nama) => [Str::lower($nama) => $id]);
        $tiers = array_keys(StandardValue::options(StandardValue::TIER));
        $rows = $errors = [];
        $number = 1;

        while (($cells = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
            $number++;
            if (trim(implode('', $cells)) === '') {
                continue;
            }

            $row = [];
            foreach (self::COLUMNS as $column) {
                $row[$column] = trim((string) ($cells[array_search($column, $header, true)] ?? ''));
            }
            $row['kode'] = Str::upper($row['kode']);
            $row['tier'] = Str::upper($row['tier']);
            $row['site_id'] = $sites[Str::lower($row['site'])] ?? null;

            $error = match (true) {
                ! preg_match(self::CODE_PATTERN, $row['kode']) || strlen($row['kode']) > 20 => "kode \"{$row['kode']}\" tidak valid",
                isset($rows[$row['kode']]) => "kode {$row['kode']} muncul lebih dari sekali",
                $row['nama'] === '' || mb_strlen($row['nama']) > 150 => 'nama kosong atau terlalu panjang',
                ! in_array($row['tier'], $tiers, true) => "tier \"{$row['tier']}\" tidak valid",
                $row['site_id'] === null => "site \"{$row['site']}\" tidak ada di master data",
                default => null,
            };

            if ($error) {
                $errors[] = "Baris {$number}: {$error}.";
            } else {
                $rows[$row['kode']] = $row;
            }
        }
        fclose($stream);

        if ($errors) {
            $more = count($errors) - 10;
            $this->fail(array_merge(
                array_slice($errors, 0, 10),
                $more > 0 ? ["… dan {$more} kesalahan lain."] : [],
                ['Tidak ada data yang disimpan.'],
            ));
        }
        if (! $rows) {
            $this->fail(['File tidak berisi data karyawan.']);
        }

        return array_values($rows);
    }

    private function fail(array $messages): never
    {
        throw ValidationException::withMessages(['file' => $messages]);
    }
}
