<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Closure;

class UseSessionForWebSocket
{
    public function handle(Request $request, Closure $next)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $request->setLaravelSession(app('session')->driver());

        return $next($request);
    }
}
