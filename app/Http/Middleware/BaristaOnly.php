<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class BaristaOnly
{
    public function handle(Request $request, Closure $next)
    {
        if (! auth()->check() || ! auth()->user()->isBarista()) {
            abort(403, 'Akses ditolak. Hanya Barista yang dapat mengakses halaman ini.');
        }

        return $next($request);
    }
}

