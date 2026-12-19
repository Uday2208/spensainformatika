<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (method_exists($response, 'header')) {
            $response->header('X-Content-Type-Options', 'nosniff');
            $response->header('X-Frame-Options', 'SAMEORIGIN');
            $response->header('Referrer-Policy', 'strict-origin-when-cross-origin');
            $response->header('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
            // CSP enforcing ketat: Alpine build CSP (@alpinejs/csp) +
            // Chart.js self-host lewat bundel Vite, tidak ada script
            // eksternal, handler inline, script inline, maupun ekspresi
            // Alpine non-path. script-src dan style-src sama-sama
            // 'self' tanpa 'unsafe-inline'/'unsafe-eval': semua CSS
            // di bundel Vite (resources/css/app.css) atau file statis
            // public/css/statis.css; nilai dinamis lewat data-* + JS.
            $response->header('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self'",
                "style-src 'self'",
                "font-src 'self' data:",
                "img-src 'self' data: blob: https:",
                "connect-src 'self'",
                "media-src 'self' data: blob:",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'self'",
                "worker-src 'self'",
                "manifest-src 'self'",
            ]));
            if ($request->secure()) {
                $response->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            }
        }

        return $response;
    }
}
