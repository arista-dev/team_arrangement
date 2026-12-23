<?php

namespace App\Models;

use App\Models\Concerns\HasDeletedFlag;
use Illuminate\Database\Eloquent\Model;

/** Nilai baku (lookup): status_kehadiran, alasan_mutasi, tier. */
class StandardValue extends Model
{
    use HasDeletedFlag;

    public const STATUS_KEHADIRAN = 'status_kehadiran';
    public const ALASAN_MUTASI = 'alasan_mutasi';
    public const TIER = 'tier';

    public $timestamps = false;

    protected $table = 'standard_values';

    protected $guarded = [];

    /** @return array<string, string> value => label, urut sesuai id */
    public static function options(string $key): array
    {
        return static::where('key', $key)->orderBy('id')->pluck('label', 'value')->all();
    }
}
