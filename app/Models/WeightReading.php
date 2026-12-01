<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeightReading extends Model
{
    protected $fillable = ['device_id', 'weight_kg', 'measured_at'];

    protected function casts(): array
    {
        return ['weight_kg' => 'decimal:3', 'measured_at' => 'datetime'];
    }
}
