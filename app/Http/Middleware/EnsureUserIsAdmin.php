<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        abort_unless($user && $user->isAdmin(), 403, 'Hanya admin yang dapat mengakses halaman ini.');

        return $next($request);
    }
}
