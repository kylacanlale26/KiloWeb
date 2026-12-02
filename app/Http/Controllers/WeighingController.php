<?php

namespace App\Http\Controllers;

use App\Models\Weighing;
use App\Models\WeightPriceRange;
use App\Models\WeightReading;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WeighingController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $reading = WeightReading::query()->latest('measured_at')->first();
        if (! $reading) {
            return response()->json(['message' => 'No scale reading is available to save yet.'], 422);
        }

        $weightKg = (float) $reading->weight_kg;
        $weighedAt = now();
        $weighing = DB::transaction(function () use ($request, $reading, $weightKg, $weighedAt) {
            // Keep a timestamped snapshot for this saved weighing, separate from
            // the continuous ESP32 readings arriving in the background.
            $savedReading = WeightReading::create([
                'device_id' => $reading->device_id,
                'weight_kg' => $weightKg,
                'measured_at' => $weighedAt,
            ]);

            $range = WeightPriceRange::query()->where('is_active', true)
                ->where('min_weight_kg', '<=', $weightKg)
                ->where('max_weight_kg', '>=', $weightKg)
                ->orderBy('min_weight_kg')->first();

            return Weighing::create([
                'user_id' => $request->user()->id,
                'weight_reading_id' => $savedReading->id,
                'weight_kg' => $weightKg,
                'range_label' => $range?->label() ?? 'No matching range',
                'price' => $range?->priceFor($weightKg) ?? 0,
                'weighed_at' => $weighedAt,
            ]);
        });

        return response()->json([
            'message' => 'Weighing saved.',
            'id' => $weighing->id,
            'weight_kg' => (float) $weighing->weight_kg,
            'range_label' => $weighing->range_label,
            'price' => (float) $weighing->price,
            'weighed_at' => $weighing->weighed_at->toIso8601String(),
        ], 201);
    }
}
