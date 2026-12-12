<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\HikingRoute;
use App\Services\MountainService;

/**
 * RuteStrip Portal: the page that lists every RuteStrip service and links to each site. On HUB_HOST
 * (rutestrip.com) it is that domain's home page, so every link to the main site is absolute.
 * Below the services: the latest blog articles and the directory of every mountain and
 * route in the RuteStrip list, each linking to its page on the main site.
 */
class HubController extends Controller
{
    public function show(MountainService $mountains)
    {
        $main = rtrim((string) config('app.url'), '/');

        // One query for all routes, grouped under their mountain.
        $routes = HikingRoute::query()->orderBy('name')->get(['id', 'name'])
            ->groupBy(fn (HikingRoute $r) => $mountains->slugOf($mountains->nameOf($r->name)));
        $directory = $mountains->all()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values()->map(fn (array $m) => [
            'name'   => $m['name'],
            'url'    => $main . '/gunung/' . $m['slug'],
            'routes' => ($routes->get($m['slug']) ?? collect())->map(fn (HikingRoute $r) => ['name' => $r->name, 'url' => $main . route('routes.show', $r, false)])->all(),
        ]);

        return view('hub', [
            'routeCount'    => HikingRoute::count(),
            'mountainCount' => $mountains->all()->count(),
            'provinceCount' => $mountains->all()->pluck('provinces')->flatten()->unique()->count(),
            'directory'     => $directory,
            'posts'         => BlogPost::published()->latest('published_at')->limit(3)->get(),
            'links'         => [
                'search'      => $main . '/',
                'mountains'   => $main . '/gunung',
                'app'         => 'https://app.rutestrip.ai.id/',
                'chat'        => rtrim((string) config('services.webchat.url'), '/') . '/',
                'certificate' => route('certificates.index'),
                'track'       => $main . '/lacak',
            ],
        ]);
    }
}
