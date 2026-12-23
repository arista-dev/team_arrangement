<?php

namespace App\Models;

use App\Models\Concerns\HasDeletedFlag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasDeletedFlag;

    public $timestamps = false;

    protected $table = 'role';

    protected $guarded = [];

    public function accesses(): HasMany
    {
        return $this->hasMany(RoleAccess::class);
    }
}
