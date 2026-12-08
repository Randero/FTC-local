<?php

namespace App\Models;

class NormalRange extends ClinicModel
{
    protected $casts = ['age_min' => 'float', 'age_max' => 'float', 'min_value' => 'float', 'max_value' => 'float'];
}
