<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * For URLs a page loads by itself (QR images, app icons, the manifest, the
 * phone-preview iframe): keeps them out of the session's "previous URL", so
 * back() and failed-validation redirects return to the page the person was
 * actually on instead of, say, a PNG.
 */
class NoHistory
{
    public function handle(Request $request, Closure $next): Response
    {
        // StartSession skips prefetch requests when it records the previous URL.
        $request->headers->set('Purpose', 'prefetch');

        return $next($request);
    }
}
