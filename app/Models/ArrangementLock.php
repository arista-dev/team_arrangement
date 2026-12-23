<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArrangementLock extends Model
{
    public $timestamps = false;

    protected $table = 'arrangement_lock';

    protected $guarded = [];

    protected $casts = [
        'started_at'       => 'datetime',
        'last_activity_at' => 'datetime',
        'released_at'      => 'datetime',
    ];

    /** Tidak ada aktivitas melewati batas waktu, sehingga boleh diambil alih. */
    public function isExpired(): bool
    {
        return $this->last_activity_at->lte(now()->subMinutes(config('arrangement.lock_timeout_minutes')));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDeleted();
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by')->withDeleted();
    }
}
