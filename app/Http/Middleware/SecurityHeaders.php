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
            $response->header('X-Frame-Options', 'SAMEORIGIN'); // Prevents Clickjacking
            $response->header('X-Content-Type-Options', 'nosniff'); // Prevents MIME sniffing
            $response->header('X-XSS-Protection', '1; mode=block'); // Legacy XSS Protection
            $response->header('Referrer-Policy', 'strict-origin-when-cross-origin');
            
            // Content Security Policy (Solo se aplica estrictamente si NO estamos en local)
            // Vite usa inyecciones complejas dinámicas en desarrollo que a menudo chocan con CSP.
            if (!app()->environment('local')) {
                $csp = "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: blob:; connect-src 'self';";
                $response->header('Content-Security-Policy', $csp);
            }
        }

        return $response;
    }
}
