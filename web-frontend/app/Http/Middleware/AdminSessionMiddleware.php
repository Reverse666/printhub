<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminSessionMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (session('user.role') !== 'admin') {
            return redirect()->route('catalog.index')
                ->with('error', 'Akses ditolak. Halaman ini khusus untuk admin.');
        }

        return $next($request);
    }
}
