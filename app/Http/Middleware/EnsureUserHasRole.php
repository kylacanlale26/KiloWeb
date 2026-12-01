<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (! $request->user()) {
            return redirect('/');
        }

        if ($request->user()->role !== $role) {
            abort(403);
        }

        if ($role === 'customer' && $request->user()->account_status !== 'Active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/')->withErrors(['identity' => 'This customer account is not active. Contact an administrator for help.']);
        }

        return $next($request);
    }
}
