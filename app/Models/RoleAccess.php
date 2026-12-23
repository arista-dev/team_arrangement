<?php

namespace App\Models;

use App\Models\Concerns\HasDeletedFlag;
use Illuminate\Database\Eloquent\Model;

/** Hak akses per role. Daftar kodenya ada di config/arrangement.php. */
class RoleAccess extends Model
{
    use HasDeletedFlag;

    public $timestamps = false;

    protected $table = 'role_access';

    protected $guarded = [];
}
