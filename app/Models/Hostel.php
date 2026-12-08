<?php

namespace App\Models;

class Hostel extends ClinicModel
{
    protected $casts = ['is_active' => 'boolean'];
}
