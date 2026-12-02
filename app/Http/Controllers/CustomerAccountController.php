<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Models\Announcement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerAccountController extends Controller
{
    public function show(Request $request): View
    {
        $customer = $request->user();
        $rewards = Announcement::query()->whereIn('category', ['Rewards', 'Vouchers'])
            ->where(fn ($query) => $query->where('status', 'Published')->orWhere(fn ($scheduled) => $scheduled->where('status', 'Scheduled')->whereNotNull('publication_at')->where('publication_at', '<=', now())))
            ->where(fn ($query) => $query->whereNull('publication_at')->orWhere('publication_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('expiration_date')->orWhereDate('expiration_date', '>=', today()))
            ->where(fn ($query) => $query->whereNull('recipient_user_id')->orWhere('recipient_user_id', $customer->id))
            ->withExists(['claims as claimed' => fn ($query) => $query->where('user_id', $customer->id)])
            ->latest('publication_at')->get();
        return view('customer.account', compact('customer', 'rewards'));
    }

    public function claimReward(Request $request, Announcement $announcement): RedirectResponse
    {
        abort_unless(in_array($announcement->category, ['Rewards', 'Vouchers'], true) && $announcement->isVisibleToCustomers($request->user()), 404);
        DB::table('reward_claims')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'announcement_id' => $announcement->id,
            'claimed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('reward_success', 'Reward claimed successfully.');
    }

    public function updateProfile(Request $request): JsonResponse|RedirectResponse
    {
        $customer = $request->user();
        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);

        $customer->fill($data)->save();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Your profile has been updated.',
                'profile' => [
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'address' => $customer->address,
                ],
            ]);
        }

        return back()->with('profile_success', 'Your profile has been updated.');
    }

    public function updatePassword(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
        ]);

        $request->user()->forceFill([
            'password' => Hash::make($data['password']),
        ])->save();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Your password has been changed.']);
        }

        return back()->with('password_success', 'Your password has been changed.');
    }
}
