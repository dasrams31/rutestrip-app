<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * certificate.rutestrip.ai.id (CERTIFICATE_HOST) serves the same application, so
 * without this every page of the site would also answer there. Only the
 * certificate pages, sign-in, sign-up, the language switch and that host's own
 * robots.txt and sitemap.xml stay there;
 * any other page is sent to the same address on the main site.
 */
class KeepCertificateHost
{
    private const STAY = ['certificates.*', 'login', 'register', 'lang.switch', 'robots', 'sitemap'];

    public function handle(Request $request, Closure $next): Response
    {
        $host = config('services.certificate.host');

        if ($host && $request->getHost() === $host && $request->isMethod('GET') && ! $request->routeIs(...self::STAY)) {
            return redirect()->away(rtrim((string) config('app.url'), '/') . $request->getRequestUri());
        }

        return $next($request);
    }
}
