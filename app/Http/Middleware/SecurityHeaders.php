<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Consignes données au navigateur : aucun script étranger, aucune page cachée dans un autre site, toujours en HTTPS. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $nonce = $request->attributes->get('csp.nonce');
        $response->headers->add([
            'Content-Security-Policy' => "default-src 'none'; script-src 'self'".($nonce ? " 'nonce-$nonce'" : '')."; style-src 'self' 'unsafe-inline'; "
                ."img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'no-referrer',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ]);
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($request->bearerToken() || $request->is('api/auth/*', 'admin*')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
