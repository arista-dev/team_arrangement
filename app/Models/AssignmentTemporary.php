<?php

namespace App\Models;

use App\Models\Concerns\DescribesAssignmentChange;
use Illuminate\Database\Eloquent\Model;

/** Draft perubahan sebelum di-apply. Semua baris dalam satu batch memakai batch_name yang sama. */
class AssignmentTemporary extends Model
{
    use DescribesAssignmentChange;

    public const UPDATED_AT = null;

    protected $table = 'assignment_temporary';

    protected $guarded = [];
}
