<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ActiveUser
{
    public function handle(Request $request, Closure $next)
    {
        abort_if($request->user()->isSuspended(), 403, 'Tu cuenta está suspendida. Contacta al administrador.');

        return $next($request);
    }
}
