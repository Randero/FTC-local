<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/** Base for detail rows that belong to a parent record and so have no school_id of their own. */
abstract class ChildModel extends Model
{
    use Auditable;

    protected $guarded = ['id'];
}
