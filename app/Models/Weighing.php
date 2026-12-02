<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Weighing extends Model
{
    protected $fillable = ['user_id', 'weight_reading_id', 'weight_kg', 'gross_weight_kg', 'tare_weight_kg', 'net_weight_kg', 'range_label', 'price', 'weighed_at'];

    protected function casts(): array
    {
        return ['weight_kg' => 'decimal:3', 'gross_weight_kg' => 'decimal:3', 'tare_weight_kg' => 'decimal:3', 'net_weight_kg' => 'decimal:3', 'price' => 'decimal:2', 'weighed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function weightReading(): BelongsTo
    {
        return $this->belongsTo(WeightReading::class);
    }
}
