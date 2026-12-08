<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user || ! $user->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'Akses ditolak. Silakan masuk sebagai admin.',
                ], $user ? 403 : 401);
            }

            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
