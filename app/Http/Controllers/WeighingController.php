<?php

namespace App\Http\Controllers;

use App\Models\Weighing;
use App\Models\WeightPriceRange;
use App\Models\WeightReading;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WeighingController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $reading = WeightReading::query()->latest('measured_at')->first();
        if (! $reading || $reading->measured_at->lt(now()->subSeconds(10))) {
            return response()->json(['message' => 'No recent scale reading is available.'], 422);
        }

        $weightKg = (float) $reading->weight_kg;
        $range = WeightPriceRange::query()->where('is_active', true)
            ->where('min_weight_kg', '<=', $weightKg)
            ->where('max_weight_kg', '>=', $weightKg)
            ->orderBy('min_weight_kg')->first();

        $weighing = Weighing::create([
            'user_id' => $request->user()->id,
            'weight_reading_id' => $reading->id,
            'weight_kg' => $weightKg,
            'range_label' => $range?->label() ?? 'No matching range',
            'price' => $range?->priceFor($weightKg) ?? 0,
            'weighed_at' => $reading->measured_at,
        ]);

        return response()->json(['message' => 'Weighing saved.', 'id' => $weighing->id], 201);
    }
}
