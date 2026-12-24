<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aplica cabeceras de endurecimiento HTTP (CSP compatible con Vite/Livewire,
 * Permissions-Policy, X-Frame-Options, Referrer-Policy y HSTS bajo HTTPS).
 */
class CabecerasSeguridadHttp
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(self "https://www.paypal.com" "https://www.sandbox.paypal.com")', false);

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains', false);
        }

        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($contentType === '' || str_contains(strtolower($contentType), 'text/html')) {
            $paypalHosts = 'https://www.paypal.com https://www.sandbox.paypal.com https://*.paypalobjects.com';
            $connectSrc = app()->isLocal()
                ? "connect-src 'self' ws: wss: {$paypalHosts}"
                : "connect-src 'self' {$paypalHosts}";
            $csp = implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval' {$paypalHosts}",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: blob: https:",
                "media-src 'self' blob: https:",
                "font-src 'self' data:",
                $connectSrc,
                "object-src 'none'",
                "frame-src 'self' {$paypalHosts} https://www.youtube-nocookie.com https://player.vimeo.com https://geo.dailymotion.com https://www.loom.com https://drive.google.com https://streamable.com https://fast.wistia.net https://rumble.com",
                "base-uri 'self'",
                "form-action 'self' https://www.paypal.com https://www.sandbox.paypal.com",
                "frame-ancestors 'self'",
            ]);
            $response->headers->set('Content-Security-Policy', $csp, false);
        }

        return $response;
    }
}
