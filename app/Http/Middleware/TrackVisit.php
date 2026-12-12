<?php

namespace App\Http\Middleware;

use App\Models\PageVisit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Counts page views for /admin/pengunjung. Only pages a person opened are
 * counted: GET, answered 200 with HTML, not the admin panel, not an admin,
 * not a bot, not a background request. No cookie is set; the visitor is a
 * hash that changes every day (see the page_visits migration).
 * Counting must never break the page, so a failed write is reported and dropped.
 */
class TrackVisit
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|monitor|curl|wget|python|java\/|go-http|headless|lighthouse|facebookexternalhit|whatsapp|telegram|scan|check/i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($this->counts($request, $response)) {
                $day = now()->toDateString();

                PageVisit::create([
                    'day'       => $day,
                    'visitor'   => hash('sha256', $day . '|' . $request->ip() . '|' . $request->userAgent() . '|' . config('app.key')),
                    'path'      => mb_substr('/' . ltrim($request->path(), '/'), 0, 191),
                    'referrer'  => $this->referrer($request),
                    'device'    => preg_match('/Mobi|Android|iPhone|iPad/i', (string) $request->userAgent()) ? 'ponsel' : 'komputer',
                    'is_member' => $request->user() !== null,
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $response;
    }

    private function counts(Request $request, Response $response): bool
    {
        $agent = (string) $request->userAgent();

        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $request->ajax()
            && ! $request->expectsJson()
            && ! $request->is('admin', 'admin/*', 'up')
            && ! $request->headers->has('Purpose')
            && ! $request->headers->has('Sec-Purpose')
            && $agent !== ''
            && ! preg_match(self::BOTS, $agent)
            && ! $request->user()?->isAdmin();
    }

    /** Host of the page the visitor came from, or null for a direct visit or a link inside the site. */
    private function referrer(Request $request): ?string
    {
        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        if (! is_string($host) || $host === '' || strcasecmp($host, $request->getHost()) === 0) {
            return null;
        }

        return mb_substr(strtolower(preg_replace('/^www\./i', '', $host)), 0, 191);
    }
}
