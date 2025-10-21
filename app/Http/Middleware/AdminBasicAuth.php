<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminBasicAuth
{
    public function handle(Request $request, Closure $next)
    {
        $user = env('ADMIN_USER', 'admin');
        $pass = env('ADMIN_PASS', 'admin');

        if (!isset($_SERVER['PHP_AUTH_USER'])) {
            header('WWW-Authenticate: Basic realm="Admin"');
            return response('Auth required', 401);
        }

        if ($_SERVER['PHP_AUTH_USER'] !== $user || ($_SERVER['PHP_AUTH_PW'] ?? '') !== $pass) {
            return response('Forbidden', 403);
        }

        return $next($request);
    }
}
