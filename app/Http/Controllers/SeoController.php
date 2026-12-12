<?php
namespace App\Http\Controllers;

use App\Models\HikingRoute;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * robots.txt and sitemap.xml for search engines (Google, Bing, ...).
 * The certificate host (CERTIFICATE_HOST) gets its own pair: only its landing page
 * is meant for search results; certificate pages carry hikers' names and stay out.
 */
class SeoController extends Controller
{
    private function onCertificateHost(): bool
    {
        $host = config('services.certificate.host');

        return $host && request()->getHost() === $host;
    }

    private function onHubHost(): bool
    {
        $host = config('services.hub.host');

        return $host && request()->getHost() === $host;
    }

    public function robots(): Response
    {
        if ($this->onHubHost()) {
            return response("User-agent: *\nAllow: /\nDisallow: /login\nDisallow: /register\n\nSitemap: " . route('sitemap') . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        if ($this->onCertificateHost()) {
            $lines = ['User-agent: *', 'Allow: /', 'Disallow: /cek', 'Disallow: /login', 'Disallow: /register', '', 'Sitemap: ' . route('sitemap')];

            return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /profile',
            'Disallow: /favorites',
            'Disallow: /history',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /routes/create',
            'Disallow: /routes-batch',
            'Disallow: /evaluation',
            'Disallow: /chat/',
            'Disallow: /*/versions/create',
            '',
            'Sitemap: ' . route('sitemap'),
        ];

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** The portal's own sitemap: its home page, the blog and every published article. */
    private function hubSitemap(): string
    {
        $posts = \App\Models\BlogPost::published()->latest('published_at')->get(['id', 'slug', 'updated_at', 'published_at']);
        $latest = $posts->max('updated_at');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
            . '  <url><loc>' . e(route('hub')) . '</loc><changefreq>weekly</changefreq><priority>1.0</priority></url>' . "\n"
            . '  <url><loc>' . e(route('blog.index')) . '</loc>' . ($latest ? '<lastmod>' . $latest->toAtomString() . '</lastmod>' : '') . '<changefreq>weekly</changefreq><priority>0.8</priority></url>' . "\n";
        foreach ($posts as $post) {
            $xml .= '  <url><loc>' . e(route('blog.show', $post)) . '</loc><lastmod>' . $post->updated_at->toAtomString() . '</lastmod><changefreq>monthly</changefreq><priority>0.7</priority></url>' . "\n";
        }

        return $xml . '</urlset>' . "\n";
    }

    public function sitemap(): Response
    {
        if ($this->onHubHost()) {
            return response($this->hubSitemap(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
        }

        if ($this->onCertificateHost()) {
            $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
                . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
                . '  <url><loc>' . e(route('certificates.index')) . '</loc><changefreq>monthly</changefreq><priority>1.0</priority></url>' . "\n"
                . '</urlset>' . "\n";

            return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
        }

        $xml = Cache::remember('sitemap_xml', 3600, function () {
            $urls = [
                ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'weekly', 'lastmod' => null],
                ['loc' => route('routes.index'), 'priority' => '0.9', 'changefreq' => 'weekly', 'lastmod' => null],
                ['loc' => route('architecture'), 'priority' => '0.3', 'changefreq' => 'monthly', 'lastmod' => null],
                ['loc' => route('mountains.index'), 'priority' => '0.8', 'changefreq' => 'weekly', 'lastmod' => null],
                ['loc' => route('live.enter'), 'priority' => '0.4', 'changefreq' => 'monthly', 'lastmod' => null],
            ];
            if (! config('services.hub.host')) {
                $urls[] = ['loc' => route('hub'), 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => null];
                // Without a portal domain the blog lives on this site.
                $urls[] = ['loc' => route('blog.index'), 'priority' => '0.7', 'changefreq' => 'weekly', 'lastmod' => null];
                foreach (\App\Models\BlogPost::published()->get(['id', 'slug', 'updated_at']) as $post) {
                    $urls[] = ['loc' => route('blog.show', $post), 'priority' => '0.7', 'changefreq' => 'monthly', 'lastmod' => $post->updated_at->toAtomString()];
                }
            }
            foreach (app(\App\Services\MountainService::class)->all() as $mountain) {
                $urls[] = ['loc' => route('mountains.show', $mountain['slug']), 'priority' => '0.8', 'changefreq' => 'monthly', 'lastmod' => null];
            }

            HikingRoute::query()->orderBy('id')->get(['id', 'name', 'updated_at'])->each(function (HikingRoute $route) use (&$urls) {
                $urls[] = [
                    'loc'        => route('routes.show', $route),
                    'priority'   => '0.8',
                    'changefreq' => 'monthly',
                    'lastmod'    => $route->updated_at?->toAtomString(),
                ];
            });

            $body = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
                . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
            foreach ($urls as $u) {
                $body .= '  <url><loc>' . e($u['loc']) . '</loc>'
                    . ($u['lastmod'] ? '<lastmod>' . $u['lastmod'] . '</lastmod>' : '')
                    . '<changefreq>' . $u['changefreq'] . '</changefreq>'
                    . '<priority>' . $u['priority'] . '</priority></url>' . "\n";
            }

            return $body . '</urlset>' . "\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
