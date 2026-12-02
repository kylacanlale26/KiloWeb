<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeightPriceRange extends Model
{
    protected $fillable = ['min_weight_kg', 'max_weight_kg', 'price', 'is_active'];

    protected function casts(): array
    {
        return ['min_weight_kg' => 'decimal:3', 'max_weight_kg' => 'decimal:3', 'price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function label(): string
    {
        return $this->formatKg((float) $this->min_weight_kg).'–'.$this->formatKg((float) $this->max_weight_kg).' kg';
    }

    public function priceFor(float $weightKg): float
    {
        return (float) $this->price;
    }

    private function formatKg(float $weightKg): string
    {
        return rtrim(rtrim(number_format($weightKg, 3, '.', ','), '0'), '.');
    }
}
