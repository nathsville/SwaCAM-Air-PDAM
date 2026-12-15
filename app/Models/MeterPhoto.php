<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MeterPhoto extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['simulated' => 'boolean', 'ai_stand' => 'integer'];
    }
}
