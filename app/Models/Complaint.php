<?php

namespace App\Models;

class Complaint extends ClinicModel
{
    protected $casts = ['is_active' => 'boolean'];
}
