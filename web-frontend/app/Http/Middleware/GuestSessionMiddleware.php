<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class GuestSessionMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (session()->has('jwt_token')) {
            return redirect()->route('catalog.index');
        }

        return $next($request);
    }
}
