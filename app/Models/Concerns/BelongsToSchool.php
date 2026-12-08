<?php

namespace App\Models\Concerns;

use App\Models\School;
use Illuminate\Database\Eloquent\Builder;

/**
 * Scopes every query to the signed-in user's school and stamps school_id on create.
 * With one school this is invisible; it is what makes the move to multi-school hosting a configuration change.
 */
trait BelongsToSchool
{
    protected static function bootBelongsToSchool(): void
    {
        static::addGlobalScope('school', function (Builder $query) {
            $query->where($query->getModel()->getTable().'.school_id', School::currentId());
        });

        static::creating(function ($model) {
            if (! $model->school_id) {
                $model->school_id = School::currentId();
            }
        });
    }
}
