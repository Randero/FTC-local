<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabRequestItem extends ChildModel
{
    protected $casts = ['resulted_at' => 'datetime', 'result_numeric' => 'float'];

    public function request(): BelongsTo
    {
        return $this->belongsTo(LabRequest::class, 'lab_request_id');
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(LabTest::class, 'lab_test_id');
    }

    public function resulter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resulted_by');
    }

    public function isAbnormal(): bool
    {
        return in_array($this->flag, ['low', 'high', 'abnormal'], true);
    }
}
