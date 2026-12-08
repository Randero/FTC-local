<?php

namespace App\Models;

class Vaccine extends ClinicModel
{
    protected $casts = ['is_routine' => 'boolean', 'is_active' => 'boolean'];
}
