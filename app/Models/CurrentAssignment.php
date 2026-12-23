<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Posisi & status live, satu baris per karyawan. */
class CurrentAssignment extends Model
{
    public const CREATED_AT = null;

    protected $table = 'current_assignment';

    protected $guarded = [];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class)->withDeleted();
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class)->withDeleted();
    }
}
