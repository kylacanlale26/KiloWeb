<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeightPriceRange extends Model
{
    protected $fillable = ['min_weight_kg', 'max_weight_kg', 'price', 'price_per_kg', 'is_active'];

    protected function casts(): array
    {
        return ['min_weight_kg' => 'decimal:3', 'max_weight_kg' => 'decimal:3', 'price' => 'decimal:2', 'price_per_kg' => 'decimal:4', 'is_active' => 'boolean'];
    }

    public function label(): string
    {
        return $this->formatKg((float) $this->min_weight_kg).'–'.$this->formatKg((float) $this->max_weight_kg).' kg';
    }

    public function priceFor(float $weightKg): float
    {
        return $this->price_per_kg !== null
            ? round((float) $this->price_per_kg * $weightKg, 2)
            : (float) $this->price;
    }

    private function formatKg(float $weightKg): string
    {
        return rtrim(rtrim(number_format($weightKg, 3, '.', ','), '0'), '.');
    }
}
