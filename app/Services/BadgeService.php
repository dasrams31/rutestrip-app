<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\HikingRoute;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Hiking badges. Nothing is stored: they are worked out from the hiker's issued
 * certificates, so every badge rests on a photo an admin reviewed, and a badge
 * goes away when its certificate is deleted.
 *
 * A mountain the hiker wrote themselves counts as a mountain, but its elevation
 * does not count: that number is typed by the hiker. Height and climb come only
 * from routes in the RuteStrip list (highest point of the GPX track and elevation_gain_m).
 */
class BadgeService
{
    /**
     * Hiker titles, lowest first: [hikes needed, or highest point needed in metres].
     * Two ways up: many hikes, or one high mountain. The last title is by hikes only.
     */
    private const TITLES = [
        'Pemula'          => [1, null],
        'Penjelajah'      => [3, 2000],
        'Pendaki Tangguh' => [6, 2800],
        'Petualang'       => [12, 3300],
        'Kawakan'         => [25, null],
    ];

    public function __construct(private MountainService $mountainList)
    {
    }

    /**
     * @return array{
     *   stats: array{certificates: int, mountains: int, highest_m: ?int, climb_m: int, reports: int},
     *   title: array{level: int, of: int, name: ?string, next: ?array{name: string, how: string}},
     *   mountains: array<int, array{name: string, count: int, slug: ?string}>,
     *   badges: array<int, array{key: string, icon: string, name: string, how: string, earned: bool, progress: ?string}>
     * }
     */
    public function forUser(User $user): array
    {
        $certificates = Certificate::query()
            ->where('user_id', $user->getKey())
            ->where('status', Certificate::APPROVED)
            ->with('route:id,name,elevation_gain_m,narrative_text,route_coordinates,gpx_file_path,updated_at')
            ->orderBy('hiked_on')
            ->get();

        $mountains = [];
        $highest = null;
        $climb = 0;
        foreach ($certificates as $certificate) {
            // One badge per mountain; hiking it again raises its count. Only mountains in the route list link to a page.
            $name = $this->mountainList->nameOf($certificate->mountain_name ?? $certificate->route?->name ?? $certificate->route_name);
            $slug = $this->mountainList->slugOf($name);
            $mountains[$slug] ??= ['name' => $name, 'count' => 0, 'slug' => $this->mountainList->find($slug) ? $slug : null];
            $mountains[$slug]['count']++;

            if ($route = $certificate->route) {
                $climb += (int) round((float) $route->elevation_gain_m);
                $top = $this->topOfRoute($route);
                $highest = $top === null ? $highest : max($highest ?? 0, $top);
            }
        }

        $count = $certificates->count();
        $peaks = count($mountains);
        $n = fn (int $value) => number_format($value, 0, ',', '.');

        $badges = [$this->badge('first', 'flag', __('Pendakian pertama'), __('Satu sertifikat terbit.'), $count >= 1, null)];
        foreach ([3 => __('Tiga gunung'), 5 => __('Lima gunung'), 10 => __('Sepuluh gunung')] as $target => $label) {
            $badges[] = $this->badge("mountains-$target", 'mountain', $label, __('Sertifikat dari :count gunung berbeda.', ['count' => $target]),
                $peaks >= $target, __(':have dari :target gunung', ['have' => $peaks, 'target' => $target]));
        }
        foreach ([2000, 3000] as $target) {
            $badges[] = $this->badge("height-$target", 'trending-up', __('Di atas :m mdpl', ['m' => $n($target)]),
                __('Mendaki jalur di daftar RuteStrip yang titik tertingginya di atas :m mdpl.', ['m' => $n($target)]),
                $highest !== null && $highest >= $target,
                $highest === null ? null : __('Tertinggi sejauh ini :m mdpl', ['m' => $n($highest)]));
        }
        foreach ([5000, 10000] as $target) {
            $badges[] = $this->badge("climb-$target", 'chart-bar', __('Tanjakan :m m', ['m' => $n($target)]),
                __('Jumlah tanjakan dari jalur di daftar RuteStrip mencapai :m m.', ['m' => $n($target)]),
                $climb >= $target, __(':have dari :target m', ['have' => $n($climb), 'target' => $n($target)]));
        }

        // Trail condition reports an admin approved: the one badge that does not need a certificate.
        $reports = \App\Models\TrailReport::where('user_id', $user->getKey())->where('status', \App\Models\TrailReport::APPROVED)->count();
        foreach ([1 => __('Pelapor jalur'), 5 => __('Lima laporan jalur')] as $target => $label) {
            $badges[] = $this->badge("reports-$target", 'shield-check', $label,
                $target === 1 ? __('Satu laporan kondisi jalur ditampilkan.') : __(':count laporan kondisi jalur ditampilkan.', ['count' => $target]),
                $reports >= $target, $target === 1 ? null : __(':have dari :target laporan', ['have' => $reports, 'target' => $target]));
        }

        return [
            'stats'     => ['certificates' => $count, 'mountains' => $peaks, 'highest_m' => $highest, 'climb_m' => $climb, 'reports' => $reports],
            'title'     => $this->title($count, $highest),
            'mountains' => array_values($mountains),
            'badges'    => $badges,
        ];
    }

    /** The highest title reached, and what the next one takes. */
    private function title(int $hikes, ?int $highest): array
    {
        $titles = array_keys(self::TITLES);
        $level = 0;
        foreach ($titles as $i => $title) {
            [$needHikes, $needHeight] = self::TITLES[$title];
            if ($hikes >= $needHikes || ($hikes > 0 && $needHeight !== null && $highest !== null && $highest >= $needHeight)) {
                $level = $i + 1;
            }
        }

        $next = null;
        if ($level < count($titles)) {
            [$needHikes, $needHeight] = self::TITLES[$titles[$level]];
            $next = ['name' => __($titles[$level]), 'how' => $needHeight === null
                ? __(':count pendakian bersertifikat.', ['count' => $needHikes])
                : __(':count pendakian bersertifikat, atau satu jalur di daftar RuteStrip dengan titik tertinggi di atas :m mdpl.',
                    ['count' => $needHikes, 'm' => number_format($needHeight, 0, ',', '.')])];
        }

        return ['level' => $level, 'of' => count($titles), 'name' => $level ? __($titles[$level - 1]) : null, 'next' => $next];
    }

    private function badge(string $key, string $icon, string $name, string $how, bool $earned, ?string $progress): array
    {
        return ['key' => $key, 'icon' => $icon, 'name' => $name, 'how' => $how, 'earned' => $earned, 'progress' => $earned ? null : $progress];
    }

    /**
     * Highest point of a listed route in metres: the figure the route page itself
     * shows (from the route narrative) when there is one. Otherwise the stored track,
     * and last the route's GPX file, read once and cached until the route changes.
     * Null when none of them carries a believable elevation.
     */
    public function topOfRoute(HikingRoute $route): ?int
    {
        if ($route->max_elevation_m) {
            return $route->max_elevation_m;
        }

        $key = 'route-top:' . $route->getKey() . ':' . ($route->updated_at?->timestamp ?? 0);
        $top = Cache::remember($key, now()->addDays(30), function () use ($route) {
            $top = $this->topOf((array) $route->route_coordinates);
            if ($top === null && $route->gpx_file_path && Storage::disk('public')->exists($route->gpx_file_path)) {
                preg_match_all('/<ele>\s*(-?\d+(?:\.\d+)?)\s*<\/ele>/', (string) Storage::disk('public')->get($route->gpx_file_path), $found);
                $values = array_filter(array_map('floatval', $found[1]), fn ($m) => $m > 0 && $m < 9000);
                $top = $values ? (int) round(max($values)) : null;
            }

            return $top ?? 0; // 0 = "none": the cache does not keep null
        });

        return $top > 0 ? $top : null;
    }

    /** Highest point of a track ([lat, lng, elevation] per point), or null when it carries no elevation. */
    private function topOf(array $coordinates): ?int
    {
        $top = null;
        foreach ($coordinates as $point) {
            if (is_array($point) && isset($point[2]) && is_numeric($point[2])) {
                $top = max($top ?? (float) $point[2], (float) $point[2]);
            }
        }

        return $top === null ? null : (int) round($top);
    }
}
