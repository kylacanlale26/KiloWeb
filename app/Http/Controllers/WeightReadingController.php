<?php

namespace App\Http\Controllers;

use App\Models\WeightReading;
use App\Models\WeightPriceRange;
use App\Models\Weighing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WeightReadingController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $expectedToken = (string) config('services.esp32.token');
        $providedToken = (string) $request->bearerToken();

        if ($expectedToken === '' || $providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            return response()->json(['message' => 'Unauthorized device'], 401);
        }

        $validated = $request->validate([
            'device_id' => ['required', 'string', 'max:100'],
            'weight_kg' => ['required', 'numeric', 'min:0', 'max:100000'],
            'measured_at' => ['nullable', 'date'],
        ]);

        $reading = WeightReading::create([
            'device_id' => $validated['device_id'],
            'weight_kg' => $validated['weight_kg'],
            'measured_at' => $validated['measured_at'] ?? now(),
        ]);

        return response()->json([
            'ok' => true,
            'reading' => [
                'weight_kg' => (float) $reading->weight_kg,
                'measured_at' => $reading->measured_at->toIso8601String(),
            ],
        ], 201);
    }

    public function latest(Request $request): JsonResponse
    {
        $reading = WeightReading::query()->latest('measured_at')->first();

        $weightKg = (float) ($reading?->weight_kg ?? 0);
        $range = WeightPriceRange::query()->where('is_active', true)
            ->where('min_weight_kg', '<=', $weightKg)
            ->where('max_weight_kg', '>=', $weightKg)
            ->orderBy('min_weight_kg')->first();
        $lastSaved = Weighing::query()->where('user_id', $request->user()->id)->latest('weighed_at')->first();

        return response()->json([
            'weight_kg' => $weightKg,
            'measured_at' => $reading?->measured_at?->toIso8601String(),
            'price' => $range?->priceFor($weightKg) ?? 0,
            'range_label' => $range?->label() ?? 'No matching range',
            'range_min_kg' => $range ? (float) $range->min_weight_kg : 0,
            'range_max_kg' => $range ? (float) $range->max_weight_kg : 0,
            'matched_range' => $range !== null,
            'weight_record_count' => Weighing::query()->where('user_id', $request->user()->id)->count(),
            'latest_saved' => $lastSaved ? [
                'weight_kg' => (float) $lastSaved->weight_kg,
                'price' => (float) $lastSaved->price,
                'weighed_at' => $lastSaved->weighed_at->toIso8601String(),
            ] : null,
            'price_ranges' => WeightPriceRange::query()->where('is_active', true)->orderBy('min_weight_kg')->get()->map(fn ($item) => [
                'min_kg' => (float) $item->min_weight_kg,
                'max_kg' => (float) $item->max_weight_kg,
                'price' => (float) $item->price,
                'price_per_kg' => $item->price_per_kg === null ? null : (float) $item->price_per_kg,
            ])->values(),
        ]);
    }
}
