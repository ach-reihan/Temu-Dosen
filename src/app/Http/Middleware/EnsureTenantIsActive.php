<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantIsActive
{
    /**
     * Ensure the authenticated user belongs to an active tenant.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $user->loadMissing('tenant');

            if (! $user->tenant || ! $user->tenant->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Program studi / institusi Anda sedang nonaktif. Hubungi administrator.',
                    ], 403);
                }

                return redirect()
                    ->route('login')
                    ->withErrors(['identifier' => 'Program studi / institusi Anda sedang nonaktif. Hubungi administrator.']);
            }
        }

        return $next($request);
    }
}
