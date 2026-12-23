<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Soft delete memakai kolom boolean `deleted`.
 * Query biasa hanya melihat baris aktif; pakai withDeleted() untuk melihat semuanya
 * (mis. nama karyawan/site di riwayat).
 */
trait HasDeletedFlag
{
    protected static function bootHasDeletedFlag(): void
    {
        static::addGlobalScope('active', fn (Builder $query) => $query->where($query->qualifyColumn('deleted'), false));
    }

    protected function initializeHasDeletedFlag(): void
    {
        $this->mergeCasts(['deleted' => 'boolean']);
    }

    public function scopeWithDeleted(Builder $query): Builder
    {
        return $query->withoutGlobalScope('active');
    }
}
