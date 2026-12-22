<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureFilamentAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || !method_exists($user, 'canAccessFilament') || !$user->canAccessFilament()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => false,
                    'code'    => 403,
                    'message' => 'Forbidden: Admin Panel access is restricted to Administrators only.',
                ], 403);
            }

            if ($user && method_exists($user, 'isFieldAgent') && $user->isFieldAgent() && !$user->isSellerOwner()) {
                return redirect()->route('agent.dashboard')
                    ->with('error', 'Admin Panel access is restricted to Administrators only.');
            }

            if ($user && method_exists($user, 'isSeller') && $user->isSeller()) {
                return redirect('/seller/dashboard')
                    ->with('error', 'Admin Panel access is restricted to Administrators only.');
            }

            abort(403, 'Admin Panel access is restricted to Administrators only.');
        }

        return $next($request);
    }
}
