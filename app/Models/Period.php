<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Period extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['opens_at' => 'immutable_datetime', 'closes_at' => 'immutable_datetime'];
    }

    public function isOpen(): bool
    {
        return now()->betweenIncluded($this->opens_at, $this->closes_at);
    }
}
