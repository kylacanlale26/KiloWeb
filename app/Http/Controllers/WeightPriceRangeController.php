<?php

namespace App\Http\Controllers;

use App\Models\WeightPriceRange;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WeightPriceRangeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(WeightPriceRange::query()->orderBy('min_weight_kg')->get()->map(fn ($range) => $this->format($range)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $this->ensureNoOverlap($data);
        $range = WeightPriceRange::create($data);
        return response()->json($this->format($range), 201);
    }

    public function update(Request $request, WeightPriceRange $weightPriceRange): JsonResponse
    {
        $data = $this->validated($request);
        $this->ensureNoOverlap($data, $weightPriceRange->id);
        $weightPriceRange->update($data);
        return response()->json($this->format($weightPriceRange->refresh()));
    }

    public function destroy(WeightPriceRange $weightPriceRange): JsonResponse
    {
        $weightPriceRange->delete();
        return response()->json(['ok' => true]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'min_weight_kg' => ['required', 'numeric', 'decimal:0,3', 'min:0', 'max:100000'],
            'max_weight_kg' => ['required', 'numeric', 'decimal:0,3', 'gt:min_weight_kg', 'max:100000'],
            'price' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'price_per_kg' => ['nullable', 'numeric', 'gt:0', 'max:100000000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function ensureNoOverlap(array $data, ?int $exceptId = null): void
    {
        if (! $data['is_active']) return;

        $overlap = WeightPriceRange::query()->where('is_active', true)
            ->when($exceptId, fn ($query) => $query->where('id', '<>', $exceptId))
            ->where('min_weight_kg', '<=', $data['max_weight_kg'])
            ->where('max_weight_kg', '>=', $data['min_weight_kg'])->exists();
        if ($overlap) abort(response()->json(['message' => 'This range overlaps an existing active range.'], 422));
    }

    private function format(WeightPriceRange $range): array
    {
        return [
            'id' => $range->id,
            'min_kg' => (float) $range->min_weight_kg,
            'max_kg' => (float) $range->max_weight_kg,
            'price' => (float) $range->price,
            'pricePerKg' => $range->price_per_kg === null ? null : (float) $range->price_per_kg,
            'active' => (bool) $range->is_active,
            'updatedAt' => $range->updated_at?->format('M j, Y, g:i A') ?? '',
        ];
    }
}
