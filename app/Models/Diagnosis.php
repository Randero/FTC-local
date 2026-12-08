<?php

namespace App\Models;

class Diagnosis extends ClinicModel
{
    protected $casts = ['is_common' => 'boolean', 'is_active' => 'boolean'];

    public function getLabelAttribute(): string
    {
        return ($this->code ? $this->code.' · ' : '').$this->name;
    }
}
