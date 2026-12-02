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
        $data = $request->validate([
            'gross_weight_kg' => ['required', 'numeric', 'min:0', 'max:100000'],
            'tare_weight_kg' => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);
        $grossWeightKg = (float) $data['gross_weight_kg'];
        $tareWeightKg = (float) $data['tare_weight_kg'];
        if ($tareWeightKg > $grossWeightKg) {
            return response()->json(['message' => 'Tare weight cannot exceed gross weight.'], 422);
        }
        $weightKg = round($grossWeightKg - $tareWeightKg, 3);
        $reading = WeightReading::query()->latest('measured_at')->first();
        if (! $reading) {
            return response()->json(['message' => 'No scale reading is available to save yet.'], 422);
        }
        if ($reading->measured_at->lt(now()->subSeconds(10))) {
            return response()->json(['message' => 'The scale reading is no longer current. Please capture both weights again.'], 422);
        }

        $weighedAt = now();
        $weighing = DB::transaction(function () use ($request, $reading, $weightKg, $grossWeightKg, $tareWeightKg, $weighedAt) {
            // Keep a timestamped snapshot for this saved weighing, separate from
            // the continuous ESP32 readings arriving in the background.
            $savedReading = WeightReading::create([
                'device_id' => $reading->device_id,
                'weight_kg' => $grossWeightKg,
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
                'gross_weight_kg' => $grossWeightKg,
                'tare_weight_kg' => $tareWeightKg,
                'net_weight_kg' => $weightKg,
                'range_label' => $range?->label() ?? 'No matching range',
                'price' => $range?->priceFor($weightKg) ?? 0,
                'weighed_at' => $weighedAt,
            ]);
        });

        \App\Models\Announcement::create([
            'recipient_user_id' => $request->user()->id,
            'notification_only' => true,
            'title' => 'Weighing successful',
            'content' => 'Your weighing was saved successfully. Net weight: '.number_format($weightKg, 3).' kg.',
            'category' => 'General',
            'status' => 'Published',
            'publication_at' => $weighedAt,
        ]);

        return response()->json([
            'message' => 'Weighing saved.',
            'id' => $weighing->id,
            'weight_kg' => (float) $weighing->weight_kg,
            'gross_weight_kg' => (float) $weighing->gross_weight_kg,
            'tare_weight_kg' => (float) $weighing->tare_weight_kg,
            'net_weight_kg' => (float) $weighing->net_weight_kg,
            'range_label' => $weighing->range_label,
            'price' => (float) $weighing->price,
            'weighed_at' => $weighing->weighed_at->toIso8601String(),
        ], 201);
    }
}
