<?php

namespace App\Http\Controllers;

use App\Models\HikingRoute;
use App\Services\MountainService;

/**
 * RuteStrip Portal: the page that lists every RuteStrip service and links to each site. On HUB_HOST
 * (rutestrip.com) it is that domain's only page, so every link is absolute.
 */
class HubController extends Controller
{
    public function show(MountainService $mountains)
    {
        $main = rtrim((string) config('app.url'), '/');

        return view('hub', [
            'routeCount'    => HikingRoute::count(),
            'mountainCount' => $mountains->all()->count(),
            'provinceCount' => $mountains->all()->pluck('provinces')->flatten()->unique()->count(),
            'links'         => [
                'search'      => $main . '/',
                'mountains'   => $main . '/gunung',
                'app'         => 'https://app.rutestrip.ai.id/',
                'chat'        => rtrim((string) config('services.webchat.url'), '/') . '/',
                'certificate' => route('certificates.index'),
            ],
        ]);
    }
}
