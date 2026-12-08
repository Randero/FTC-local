<?php

namespace App\Models;

class EmergencyProtocol extends ClinicModel
{
    protected $casts = ['steps' => 'array', 'warning_signs' => 'array', 'do_not' => 'array'];
}
