<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FirstAidRestock extends ChildModel
{
    protected $casts = ['restocked_on' => 'date'];

    public function restocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restocked_by');
    }
}
