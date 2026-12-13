<?php

namespace App\Services;

use App\Models\HikingRoute;
use Carbon\Carbon;

/**
 * Day plan for one route: when you reach the top, when you have to turn around and when
 * you are back, from the route's Naismith time, a pace and the sunset at the trailhead.
 *
 * Nothing is stored and nothing needs the network: the plan is its three inputs (date,
 * start time, pace), so the page address is the plan and can be shared as a link.
 * The sunset is worked out from the date and the trailhead coordinates (date_sun_info).
 *
 * The rules, also printed on the page so nobody takes the numbers for more than they are:
 *  - up   = Naismith time x pace factor (Naismith itself assumes a fit walker, no breaks)
 *  - down = two thirds of the way up (rule of thumb)
 *  - turn around so that you are back BUFFER_MINUTES before sunset
 */
class TripPlanService
{
    /** Pace => factor on the Naismith time. */
    public const PACES = ['cepat' => 1.0, 'biasa' => 1.25, 'santai' => 1.5];

    public const DEFAULT_PACE  = 'biasa';
    public const DEFAULT_START = '06:00';

    /** The way down takes this share of the way up. */
    public const DOWN_SHARE = 2 / 3;

    /** Be back at the trailhead this long before sunset. */
    public const BUFFER_MINUTES = 60;

    /** Above this height the summit list gets the extra warm layer. */
    public const HIGH_SUMMIT_M = 3000;

    /** From this many hours up, most groups camp: the list gets the camp gear. */
    public const CAMP_FROM_HOURS = 6;

    /** How far ahead a plan can be made. */
    public const MAX_DAYS_AHEAD = 366;

    /**
     * Cleans the query string: anything missing or wrong falls back to tomorrow, 06:00, normal pace.
     *
     * @return array{date: Carbon, start: string, pace: string}
     */
    public function input(?string $date, ?string $start, ?string $pace): array
    {
        $tz = RouteConditionsService::TIMEZONE;
        $today = Carbon::now($tz)->startOfDay();
        $day = null;
        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            try {
                $day = Carbon::createFromFormat('!Y-m-d', $date, $tz);
            } catch (\Throwable) {
                $day = null;
            }
        }
        if (! $day || $day->format('Y-m-d') !== $date || $day->lt($today) || $day->gt($today->copy()->addDays(self::MAX_DAYS_AHEAD))) {
            $day = $today->copy()->addDay();
        }

        return [
            'date'  => $day,
            'start' => is_string($start) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $start) ? $start : self::DEFAULT_START,
            'pace'  => is_string($pace) && isset(self::PACES[$pace]) ? $pace : self::DEFAULT_PACE,
        ];
    }

    /**
     * The schedule, or null when the route has no walking time to plan with.
     *
     * "returns" is false for routes that do not end on a summit (crossings, loops, crater
     * walks): their Naismith time is the whole walk, so there is no way down to add.
     */
    public function schedule(HikingRoute $route, Carbon $date, string $start, string $pace): ?array
    {
        $hours = (float) $route->naismith_duration_hour;
        if ($hours <= 0) {
            return null;
        }

        $tz = RouteConditionsService::TIMEZONE;
        $returns = $route->summit_route !== false;
        $up = (int) round($hours * 60 * (self::PACES[$pace] ?? self::PACES[self::DEFAULT_PACE]));
        $down = $returns ? (int) round($up * self::DOWN_SHARE) : 0;

        $begin = Carbon::parse($date->format('Y-m-d') . ' ' . $start, $tz);
        $top = $begin->copy()->addMinutes($up);
        $back = $top->copy()->addMinutes($down);

        [$sunrise, $sunset] = $this->sun($route, $date);
        $turn = $sunset?->copy()->subMinutes($down + self::BUFFER_MINUTES);

        return [
            'returns'      => $returns,
            'up_minutes'   => $up,
            'down_minutes' => $down,
            'start'        => $begin,
            'top'          => $top,
            'back'         => $back,
            'sunrise'      => $sunrise,
            'sunset'       => $sunset,
            // Latest moment to turn around (or, on a one-way walk, to be at the end).
            'turn'         => $turn,
            // Positive: time in hand at the top before the turnaround. Negative: too late by that much.
            'spare_minutes' => $turn ? (int) round(($turn->getTimestamp() - $top->getTimestamp()) / 60) : null,
            'latest_start' => $turn?->copy()->subMinutes($up),
            'dark_start'   => $sunrise ? $begin->lt($sunrise) : false,
        ];
    }

    /**
     * What to carry. The first items are the same for every hike; the last ones depend on
     * the route. Keys are stable: the page remembers ticked items by key.
     *
     * @return array<string, string>
     */
    public function packing(HikingRoute $route, ?array $schedule): array
    {
        $items = [
            'lampu'    => __('Senter kepala dan baterai cadangan'),
            'hujan'    => __('Jas hujan'),
            'hangat'   => __('Jaket hangat dan pakaian ganti yang kering'),
            'air'      => __('Air minum dan makanan, termasuk cadangan'),
            'p3k'      => __('Kotak P3K dan obat pribadi'),
            'hp'       => __('HP terisi penuh, power bank, dan file GPX jalur ini'),
            'identitas' => __('Kartu identitas dan uang untuk tiket masuk'),
            'sepatu'   => __('Sepatu yang sudah biasa kamu pakai'),
            'sampah'   => __('Kantong sampah untuk dibawa turun'),
        ];
        if (($route->max_elevation_m ?? 0) >= self::HIGH_SUMMIT_M) {
            $items['puncak'] = __('Sarung tangan, kupluk, dan lapisan hangat tambahan untuk puncak di atas 3.000 m');
        }
        if ($schedule && $schedule['up_minutes'] >= self::CAMP_FROM_HOURS * 60) {
            $items['kemah'] = __('Tenda, kantong tidur, dan matras kalau kamu bermalam');
        }

        return $items;
    }

    /** Sunrise and sunset at the trailhead on that day, or [null, null] without coordinates. */
    private function sun(HikingRoute $route, Carbon $date): array
    {
        $first = is_array($route->route_coordinates) ? ($route->route_coordinates[0] ?? null) : null;
        if (! is_array($first) || ! isset($first[0], $first[1]) || ! is_numeric($first[0]) || ! is_numeric($first[1])) {
            return [null, null];
        }

        $tz = RouteConditionsService::TIMEZONE;
        $noon = Carbon::parse($date->format('Y-m-d') . ' 12:00', $tz);
        $info = date_sun_info($noon->getTimestamp(), (float) $first[0], (float) $first[1]);
        $at = fn ($value) => is_int($value) ? Carbon::createFromTimestamp($value, $tz) : null;

        return [$at($info['sunrise'] ?? null), $at($info['sunset'] ?? null)];
    }
}
