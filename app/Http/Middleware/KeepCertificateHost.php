<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * certificate.rutestrip.ai.id (CERTIFICATE_HOST) and rutestrip.com (HUB_HOST) serve
 * the same application, so without this every page of the site would also answer
 * there. Each host keeps only its own pages plus its robots.txt and sitemap.xml;
 * any other page is sent to the same address on the main site.
 */
class KeepCertificateHost
{
    private const CERTIFICATE_STAY = ['certificates.*', 'login', 'register', 'altcha.challenge', 'auth.google', 'auth.google.callback', 'lang.switch', 'robots', 'sitemap'];
    // The portal keeps its blog, and the sign-in pages: comments need an account, and a
    // session cookie from the main site does not reach this domain.
    private const HUB_STAY = ['hub', 'blog.*', 'login', 'register', 'altcha.challenge', 'auth.google', 'auth.google.callback', 'lang.switch', 'robots', 'sitemap'];

    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $certificate = config('services.certificate.host');
        $hub = config('services.hub.host');

        $stay = match (true) {
            $certificate && $host === $certificate           => self::CERTIFICATE_STAY,
            $hub && in_array($host, [$hub, 'www.' . $hub])   => self::HUB_STAY,
            default                                          => null,
        };

        if ($stay !== null && $request->isMethod('GET') && ! $request->routeIs(...$stay)) {
            // www.rutestrip.com/ has a route of its own that sends it to the bare domain.
            if ($hub && $host === 'www.' . $hub && $request->path() === '/') {
                return $next($request);
            }

            return redirect()->away(rtrim((string) config('app.url'), '/') . $request->getRequestUri());
        }

        return $next($request);
    }
}
