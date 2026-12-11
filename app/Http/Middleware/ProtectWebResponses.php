<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtectWebResponses
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'none'", replace: false);
        $response->headers->set('Referrer-Policy',
            $request->routeIs('password.reset') ? 'no-referrer' : 'strict-origin-when-cross-origin');

        if ($request->user() !== null || $request->routeIs('shop.cart.*', 'password.reset')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
