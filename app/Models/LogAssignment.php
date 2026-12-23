<?php

namespace App\Models;

use App\Models\Concerns\DescribesAssignmentChange;
use Illuminate\Database\Eloquent\Model;

/** Riwayat perubahan yang sudah diterapkan. Kolomnya sama dengan assignment_temporary. */
class LogAssignment extends Model
{
    use DescribesAssignmentChange;

    public const UPDATED_AT = null;

    protected $table = 'log_assignment';

    protected $guarded = [];

    /**
     * Nama batch berikutnya, mis. batch-20262212-01 (tahun-tanggal-bulan, waktu Jakarta).
     *
     * Nomor naik setiap ada batch baru yang masuk ke log_assignment pada hari yang sama,
     * dan kembali ke 01 pada hari berikutnya. Panggil SEKALI per batch, lalu pakai
     * hasilnya untuk semua baris batch itu. Saat apply, panggil di dalam transaksi yang
     * memegang arrangement_lock agar dua batch tidak mendapat nomor yang sama.
     */
    public static function nextBatchName(): string
    {
        $prefix = 'batch-' . now(config('arrangement.timezone'))->format('Ydm') . '-';

        $last = static::where('batch_name', 'like', $prefix . '%')
            ->distinct()
            ->pluck('batch_name')
            ->map(fn (string $name) => (int) substr($name, strlen($prefix)))
            ->max() ?? 0;

        return $prefix . str_pad((string) ($last + 1), 2, '0', STR_PAD_LEFT);
    }
}
