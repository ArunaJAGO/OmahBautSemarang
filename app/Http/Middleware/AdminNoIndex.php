<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminNoIndex
{
    private const ALLOWED_SHARE_HOSTS = [
        'omahbautsemarang.com',
        'www.omahbautsemarang.com',
    ];

    /**
     * Apply baseline security headers across responses, sanitize share_url, and prevent /admin indexing.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->query->has('share_url')) {
            $rawShareUrl = $request->query('share_url');
            if (! is_string($rawShareUrl) || ! $this->isValidShareUrl($rawShareUrl)) {
                $response = redirect()->to(url('/'), 302);

                return $this->applySecurityHeaders($request, $response);
            }
        }

        $response = $next($request);

        return $this->applySecurityHeaders($request, $response);
    }

    private function applySecurityHeaders(Request $request, Response $response): Response
    {
        $response->headers->remove('X-Powered-By');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $csp = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; "
            ."script-src 'self' 'unsafe-eval' https://cdn.jsdelivr.net; "
            ."style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
            ."font-src 'self' https://fonts.gstatic.com data:; "
            ."img-src 'self' data: blob: https:; "
            ."frame-src 'self' https://www.google.com https://maps.google.com; "
            ."connect-src 'self'";

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=63072000; includeSubDomains; preload');
            $csp .= '; upgrade-insecure-requests';
        }

        $response->headers->set('Content-Security-Policy', $csp);

        if ($request->is('admin') || $request->is('admin/*')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    private function isValidShareUrl(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '' || str_starts_with($trimmed, '//')) {
            return false;
        }

        $parts = parse_url($trimmed);
        if (
            ! is_array($parts)
            || empty($parts['scheme'])
            || empty($parts['host'])
            || ! empty($parts['user'])
            || ! empty($parts['pass'])
        ) {
            return false;
        }

        $scheme = strtolower((string) $parts['scheme']);
        $host = strtolower((string) $parts['host']);

        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return false;
        }

        return in_array($host, self::ALLOWED_SHARE_HOSTS, true);
    }
}
