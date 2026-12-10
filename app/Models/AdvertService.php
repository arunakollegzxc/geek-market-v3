<?php

namespace App\Models;

use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvertService extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['type' => ServiceType::class, 'price' => 'decimal:2', 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'disabled_at' => 'immutable_datetime'];
    }

    public function scopeActive(Builder $query, $at = null): Builder
    {
        $at ??= now();

        return $query->whereNull('disabled_at')->where('starts_at', '<=', $at)->where('ends_at', '>', $at);
    }

    public function advert()
    {
        return $this->belongsTo(Advert::class);
    }

    public function connector()
    {
        return $this->belongsTo(User::class, 'connected_by');
    }

    public function disabler()
    {
        return $this->belongsTo(User::class, 'disabled_by');
    }

    public function state(): string
    {
        if ($this->disabled_at) {
            return 'Отключена вручную';
        }
        if ($this->starts_at->isFuture()) {
            return 'Запланирована';
        }

        return $this->ends_at->isFuture() ? 'Активна' : 'Истекла';
    }
}
