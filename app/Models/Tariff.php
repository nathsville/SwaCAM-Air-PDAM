<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tariff extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['blocks' => 'array', 'simulation' => 'boolean'];
    }
}
