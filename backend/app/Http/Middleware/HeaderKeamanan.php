<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Tugas 10: header keamanan pada respons API. Nginx juga memasang
// header untuk frontend, tetapi API bisa dijangkau langsung lewat
// port backend, jadi backend tidak boleh bergantung pada Nginx
// untuk keamanannya sendiri.
class HeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->remove('X-Powered-By');

        if ($request->is('api/*')) {
            // Respons API yang sudah login tidak boleh tersimpan di
            // cache browser atau proxy bersama.
            $response->headers->set('Cache-Control', 'no-store');
        }

        return $response;
    }
}
