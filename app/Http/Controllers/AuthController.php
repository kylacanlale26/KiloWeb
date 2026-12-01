<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_or_company' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = User::create([
            'name' => $validated['name_or_company'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'role' => 'customer',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/customer/dashboard');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identity' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identity = $credentials['identity'];
        $field = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'email' : 'name';
        if (! Auth::attempt([$field => $identity, 'password' => $credentials['password']])) {
            throw ValidationException::withMessages([
                'identity' => 'These credentials do not match our records.',
            ]);
        }

        if (Auth::user()->role === 'customer' && Auth::user()->account_status !== 'Active') {
            Auth::logout();
            throw ValidationException::withMessages([
                'identity' => 'This customer account is not active. Contact an administrator for help.',
            ]);
        }

        Auth::user()->forceFill(['last_login_at' => now()])->save();
        $request->session()->regenerate();

        return Auth::user()->role === 'admin'
            ? redirect('/admin/dashboard')
            : redirect('/customer/dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
