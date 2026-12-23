<?php

namespace App\Models;

use App\Models\Concerns\HasDeletedFlag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Karyawan extends Model
{
    use HasDeletedFlag;

    public $timestamps = false;

    protected $table = 'karyawan';

    protected $guarded = [];

    public function assignment(): HasOne
    {
        return $this->hasOne(CurrentAssignment::class);
    }
}
