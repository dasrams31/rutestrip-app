<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\HikingRoute;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Mountains as a view over the route list. There is no mountains table: a
 * mountain is every published route whose name starts with the same mountain
 * ("Mt. Merbabu via Selo" and "Gunung Merbabu via Wekas" are Gunung Merbabu),
 * so a new route shows up under its mountain without any extra step.
 */
class MountainService
{
    /** Spelling variants of one mountain in the route list. */
    private const ALIASES = ['arjuna' => 'arjuno'];

    /**
     * Route names that belong to a mountain listed under another name: a peak or
     * a traverse of the same massif. Keyed by the lowercase name without "Gunung".
     */
    private const SAME_MOUNTAIN = [
        'gede'                        => 'Gunung Gede Pangrango',
        'lawu tahura'                 => 'Gunung Lawu',
        'muria puncak 29'             => 'Gunung Muria',
        'watupayon muria'             => 'Gunung Muria',
        'puncak argojembangan muria'  => 'Gunung Muria',
        'salak dua'                   => 'Gunung Salak',
        'argopuro baderan to bremi'   => 'Gunung Argopuro',
    ];

    /** "Mt. Merbabu via Selo" -> "Gunung Merbabu". */
    public function nameOf(string $routeName): string
    {
        $name = trim(preg_split('/\s+(via|ke)\s+/iu', trim($routeName), 2)[0]);
        $name = preg_replace('/^(mt\.?|mount|gn\.?|gunung)\s+/iu', 'Gunung ', $name);
        foreach (self::ALIASES as $from => $to) {
            $name = preg_replace('/\b' . preg_quote($from, '/') . '\b/iu', ucfirst($to), $name);
        }

        return self::SAME_MOUNTAIN[mb_strtolower(preg_replace('/^gunung\s+/iu', '', $name))] ?? $name;
    }

    /** "Gunung Merbabu" -> "merbabu"; "Puncak Upas" -> "puncak-upas". */
    public function slugOf(string $mountainName): string
    {
        return Str::slug(preg_replace('/^gunung\s+/iu', '', $this->nameOf($mountainName)));
    }

    /**
     * Every mountain, by name. Plain arrays so the list caches well.
     *
     * @return Collection<string, array{slug: string, name: string, provinces: string[], regencies: string[], routes: int,
     *   route_ids: int[], highest_m: ?int, shortest_km: ?float, lat: ?float, lng: ?float}>
     */
    public function all(): Collection
    {
        return collect(Cache::remember('mountains:v2', 600, function () {
            $routes = HikingRoute::query()
                ->select(['id', 'name', 'distance_km', 'narrative_text', 'province', 'regency', 'basecamp_lat', 'basecamp_lng'])
                ->selectRaw("json_extract(route_coordinates, '$[0]') as start_point")
                ->orderBy('name')
                ->get();

            $mountains = [];
            foreach ($routes as $route) {
                $name = $this->nameOf($route->name);
                $slug = $this->slugOf($name);
                if ($slug === '') {
                    continue;
                }
                $start = is_string($route->start_point) ? json_decode($route->start_point, true) : null;
                $lat = $route->basecamp_lat ?? ($start[0] ?? null);
                $lng = $route->basecamp_lng ?? ($start[1] ?? null);

                $m = $mountains[$slug] ?? ['slug' => $slug, 'name' => $name, 'provinces' => [], 'regencies' => [], 'routes' => 0,
                    'route_ids' => [], 'highest_m' => null, 'shortest_km' => null, 'lat' => null, 'lng' => null];
                $m['routes']++;
                $m['route_ids'][] = (int) $route->id;
                foreach (['provinces' => $route->province, 'regencies' => $route->regency] as $field => $value) {
                    if (filled($value) && ! in_array($value, $m[$field], true)) {
                        $m[$field][] = $value;
                    }
                }
                if ($route->max_elevation_m) {
                    $m['highest_m'] = max($m['highest_m'] ?? 0, $route->max_elevation_m);
                }
                if ($route->distance_km) {
                    $m['shortest_km'] = min($m['shortest_km'] ?? INF, (float) $route->distance_km);
                }
                if ($m['lat'] === null && is_numeric($lat) && is_numeric($lng)) {
                    $m['lat'] = (float) $lat;
                    $m['lng'] = (float) $lng;
                }
                $mountains[$slug] = $m;
            }

            uasort($mountains, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

            return $mountains;
        }));
    }

    public function find(string $slug): ?array
    {
        return $this->all()->get($slug);
    }

    /** The mountain's routes, easiest first. */
    public function routes(array $mountain): Collection
    {
        return HikingRoute::query()
            ->whereIn('id', $mountain['route_ids'])
            ->get(['id', 'name', 'distance_km', 'elevation_gain_m', 'naismith_duration_hour', 'average_grade_pct', 'narrative_text',
                'province', 'regency', 'basecamp_name', 'best_season', 'entry_fee', 'summit_route'])
            ->sortBy(fn (HikingRoute $route) => $route->difficulty_score)
            ->values();
    }

    /**
     * Nearest other mountains by trailhead, straight-line distance.
     *
     * @return array<int, array{slug: string, name: string, km: float, highest_m: ?int}>
     */
    public function nearby(array $mountain, int $limit = 5): array
    {
        if ($mountain['lat'] === null) {
            return [];
        }

        return $this->all()
            ->filter(fn ($other) => $other['slug'] !== $mountain['slug'] && $other['lat'] !== null)
            ->map(fn ($other) => ['slug' => $other['slug'], 'name' => $other['name'], 'highest_m' => $other['highest_m'],
                'km' => round($this->km($mountain['lat'], $mountain['lng'], $other['lat'], $other['lng']), 0)])
            ->sortBy('km')
            ->take($limit)
            ->values()
            ->all();
    }

    /** Hikers with an issued certificate on one of this mountain's listed routes. */
    public function hikers(array $mountain): int
    {
        return Certificate::query()
            ->where('status', Certificate::APPROVED)
            ->whereIn('hiking_route_id', $mountain['route_ids'])
            ->distinct()
            ->count('user_id');
    }

    private function km(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($a)));
    }
}
