<?php

namespace App\Models;

class House extends ClinicModel
{
    protected $casts = ['is_active' => 'boolean'];
}
