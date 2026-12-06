<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class InternalServiceAuth
{
    public function handle(Request $request, Closure $next)
    {
        $serviceKey = $request->header('X-Service-Key');

        if (!$serviceKey || $serviceKey !== config('app.internal_key')) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Service key tidak valid.',
            ], 401);
        }

        return $next($request);
    }
}
