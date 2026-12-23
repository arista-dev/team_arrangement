<?php

namespace App\Models;

use App\Models\Concerns\HasDeletedFlag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    use HasDeletedFlag;

    public $timestamps = false;

    protected $table = 'site';

    protected $guarded = [];

    public function assignments(): HasMany
    {
        return $this->hasMany(CurrentAssignment::class);
    }
}
