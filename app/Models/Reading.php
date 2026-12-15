<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reading extends Model
{
    protected $guarded = ['id', 'active_period'];

    protected $hidden = ['request_hash', 'request_key'];

    protected function casts(): array
    {
        return [
            'flags' => 'array', 'original_flags' => 'array', 'tariff_snapshot' => 'array',
            'seeded' => 'boolean', 'decided_at' => 'immutable_datetime',
        ];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(Connection::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(MeterPhoto::class, 'meter_photo_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isOperator() ? $query : $query->whereHas('connection', fn ($q) => $q->where('user_id', $user->id));
    }
}
