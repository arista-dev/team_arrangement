<?php

namespace App\Models\Concerns;

use App\Models\Karyawan;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Relasi bersama assignment_temporary dan log_assignment (kolomnya sama). */
trait DescribesAssignmentChange
{
    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class)->withDeleted();
    }

    public function beforeSite(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'before_site_id')->withDeleted();
    }

    public function afterSite(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'after_site_id')->withDeleted();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withDeleted();
    }
}
