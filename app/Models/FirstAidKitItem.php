<?php

namespace App\Models;

class FirstAidKitItem extends ChildModel
{
    public $timestamps = false;

    protected $casts = ['expires_on' => 'date'];
}
