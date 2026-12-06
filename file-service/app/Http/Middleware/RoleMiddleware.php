<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $userRole = $request->input('jwt_role') ?? $request->input('role');

        if (!$userRole || !in_array($userRole, $roles)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Peran tidak mencukupi.',
            ], 403);
        }

        return $next($request);
    }
}
