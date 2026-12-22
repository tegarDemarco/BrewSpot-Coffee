<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RiderOnly
{
    public function handle(Request $request, Closure $next)
    {
        if (! auth()->check() || ! auth()->user()->isRider()) {
            abort(403, 'Akses ditolak. Hanya Rider yang dapat mengakses halaman ini.');
        }

        return $next($request);
    }
}

