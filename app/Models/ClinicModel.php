<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/** Base for every school-owned record: school scoping + audit trail. */
abstract class ClinicModel extends Model
{
    use Auditable, BelongsToSchool;

    protected $guarded = ['id', 'school_id'];
}
