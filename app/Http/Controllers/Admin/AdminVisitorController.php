<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** /admin/pengunjung: visitors and page views per day, most opened pages, where visitors came from. */
class AdminVisitorController extends Controller
{
    public const DAYS = 30;

    public function index()
    {
        $today = CarbonImmutable::today();
        $start = $today->subDays(self::DAYS - 1);
        $days  = collect(range(0, self::DAYS - 1))->map(fn ($i) => $start->addDays($i)->toDateString());

        $from = fn () => DB::table('page_visits')->where('day', '>=', $start->toDateString());

        // The visitor hash changes every day, so visitors are counted per day and then added up.
        $daily = $from()->selectRaw('day as d, count(*) as views, count(distinct visitor) as visitors')
            ->groupBy('day')->get()->keyBy(fn ($r) => substr((string) $r->d, 0, 10));

        $series = [
            ['key' => 'visitors', 'label' => __('Pengunjung'), 'note' => __('orang berbeda per hari'),
                'counts' => $days->map(fn ($d) => (int) ($daily[$d]->visitors ?? 0))],
            ['key' => 'views', 'label' => __('Halaman dibuka'), 'note' => __('semua tayangan halaman'),
                'counts' => $days->map(fn ($d) => (int) ($daily[$d]->views ?? 0))],
        ];
        foreach ($series as &$s) {
            $s['total'] = $s['counts']->sum();
            $s['max']   = $s['counts']->max();
            $s['today'] = $s['counts']->last();
            $s['week']  = $s['counts']->slice(-7)->sum();
        }
        unset($s);

        $pages = $from()->selectRaw('path, count(*) as views, count(distinct visitor) as visitors')
            ->groupBy('path')->orderByDesc('views')->orderBy('path')->limit(15)->get();

        $referrers = $from()->whereNotNull('referrer')
            ->selectRaw('referrer, count(*) as views')
            ->groupBy('referrer')->orderByDesc('views')->orderBy('referrer')->limit(10)->get();

        $devices = $from()->selectRaw('device, count(*) as views')->groupBy('device')->pluck('views', 'device');
        $members = (int) $from()->where('is_member', true)->count();

        return view('admin.visitors', [
            'days'      => $days,
            'series'    => $series,
            'pages'     => $pages,
            'referrers' => $referrers,
            'devices'   => $devices,
            'members'   => $members,
            'views'     => $series[1]['total'],
            'start'     => $start,
            'today'     => $today,
        ]);
    }
}
