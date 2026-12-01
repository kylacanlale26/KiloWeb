<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerAccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('customer.account', ['customer' => $request->user()]);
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
