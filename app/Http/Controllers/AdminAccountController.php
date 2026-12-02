<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminAccountController extends Controller
{
    public function index(): JsonResponse
    {
        $accounts = User::query()->where('role', 'customer')
            ->withCount('weighings')
            ->withSum('weighings', 'weight_kg')
            ->withSum('weighings', 'price')
            ->orderByDesc('created_at')->get()
            ->map(fn (User $user) => $this->format($user));

        return response()->json($accounts);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        abort_unless($user->role === 'customer', 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);
        $user->fill($data)->save();

        $fresh = User::query()->withCount('weighings')
            ->withSum('weighings', 'weight_kg')
            ->withSum('weighings', 'price')
            ->findOrFail($user->id);

        return response()->json($this->format($fresh));
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        abort_unless($user->role === 'customer', 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(['Active', 'Inactive', 'Suspended'])],
        ]);
        $user->forceFill(['account_status' => $data['status']])->save();

        return response()->json(['id' => $user->id, 'status' => $user->account_status]);
    }

    private function format(User $user): array
    {
        $recent = $user->weighings()->latest('weighed_at')->limit(3)->get();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? '',
            'registered' => $user->created_at?->toDateString() ?? '',
            'lastLogin' => $user->last_login_at?->toIso8601String(),
            'status' => $user->account_status ?? 'Active',
            'totalTransactions' => (int) $user->weighings_count,
            'totalWeightKg' => (float) ($user->weighings_sum_weight_kg ?? 0),
            'totalAmountSpent' => (float) ($user->weighings_sum_price ?? 0),
            'recentTransactions' => $recent->map(fn ($weighing) => sprintf(
                'TRX-%06d · Gross %.3f kg · Tare %.3f kg · Net %.3f kg · ₱%.2f · %s',
                $weighing->id,
                (float) ($weighing->gross_weight_kg ?? $weighing->weight_kg),
                (float) ($weighing->tare_weight_kg ?? 0),
                (float) ($weighing->net_weight_kg ?? $weighing->weight_kg),
                (float) $weighing->price,
                $weighing->weighed_at?->format('M j, Y') ?? 'Date unavailable',
            ))->implode('; '),
        ];
    }
}
