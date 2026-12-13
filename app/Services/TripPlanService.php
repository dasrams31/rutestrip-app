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

    /**
     * The plan as ready-to-show text for the app (GET /api/v1/routes/{id}/plan), in the
     * request language. Same rows, same wording and same clock format as the web page
     * (resources/views/routes/plan.blade.php): change one, change the other.
     */
    public function present(HikingRoute $route, array $input, ?array $schedule, string $planUrl): array
    {
        $locale = app()->getLocale();
        $clock = fn (?Carbon $time) => $time?->format($locale === 'en' ? 'H:i' : 'H.i');
        $span = fn (int $minutes) => __(':h j :m mnt', ['h' => intdiv(abs($minutes), 60), 'm' => abs($minutes) % 60]);
        $dateText = $input['date']->copy()->locale($locale)->translatedFormat('l, j F Y');
        $returns = $schedule['returns'] ?? true;

        $share = [__('Rencana pendakian :name', ['name' => $route->name]), $dateText];
        $out = null;
        if ($schedule) {
            $top = $clock($schedule['top']);
            $rows = [
                ['kind' => 'start', 'time' => $clock($schedule['start']), 'label' => __('Mulai jalan dari basecamp'), 'detail' => null],
                ['kind' => 'top', 'time' => $top, 'label' => $returns ? __('Perkiraan tiba di puncak') : __('Perkiraan tiba di ujung jalur'),
                    'detail' => __('jalan :t', ['t' => $span($schedule['up_minutes'])])],
            ];
            $share[] = __('Mulai dari basecamp: :t', ['t' => $clock($schedule['start'])]);
            $share[] = $returns ? __('Perkiraan tiba di puncak: :t', ['t' => $top]) : __('Perkiraan tiba di ujung jalur: :t', ['t' => $top]);
            if ($returns) {
                $rows[] = ['kind' => 'back', 'time' => $clock($schedule['back']), 'label' => __('Perkiraan tiba lagi di basecamp kalau langsung turun'),
                    'detail' => __('turun :t', ['t' => $span($schedule['down_minutes'])])];
                $share[] = __('Perkiraan tiba lagi di basecamp: :t', ['t' => $clock($schedule['back'])]);
            }
            if ($returns && $schedule['turn']) {
                $rows[] = ['kind' => 'turn', 'time' => $clock($schedule['turn']), 'label' => __('Jam balik paling lambat.'),
                    'detail' => __('Di mana pun kamu berada pada jam ini, turun. Walau puncak sudah dekat.')];
                $share[] = __('Jam balik paling lambat: :t', ['t' => $clock($schedule['turn'])]);
            }
            if ($schedule['sunset']) {
                $rows[] = ['kind' => 'sunset', 'time' => $clock($schedule['sunset']), 'label' => __('Matahari terbenam'),
                    'detail' => __('terbit :t', ['t' => $clock($schedule['sunrise'])])];
            }

            $status = null;
            if ($schedule['spare_minutes'] !== null) {
                $latest = $clock($schedule['latest_start']);
                if ($schedule['spare_minutes'] < 0) {
                    $status = [
                        'state' => 'late',
                        'title' => __('Jam mulai ini terlalu siang.'),
                        'text'  => ($returns
                            ? __('Perkiraan tiba di puncak (:top) sudah lewat jam balik (:turn).', ['top' => $top, 'turn' => $clock($schedule['turn'])])
                            : __('Perkiraan tiba di ujung jalur (:top) terlalu dekat dengan matahari terbenam (:sunset).', ['top' => $top, 'sunset' => $clock($schedule['sunset'])]))
                            . ' ' . __('Mulai paling lambat :t, pilih jalur yang lebih pendek, atau rencanakan bermalam.', ['t' => $latest]),
                    ];
                } else {
                    $spare = $span($schedule['spare_minutes']);
                    $status = [
                        'state' => 'ok',
                        'title' => null,
                        'text'  => ($returns
                            ? __('Dengan jam mulai ini kamu tiba di puncak :t sebelum jam balik.', ['t' => $spare])
                            : __('Dengan jam mulai ini kamu tiba di ujung jalur :t sebelum batas aman.', ['t' => $spare]))
                            . ' ' . __('Paling lambat mulai pukul :t.', ['t' => $latest]),
                    ];
                }
            }

            $rules = [__('Waktu naik memakai rumus Naismith dari jarak dan tanjakan jalur, lalu ditambah sesuai tempo yang kamu pilih.')];
            if ($returns) {
                $rules[] = __('Waktu turun dihitung dua pertiga waktu naik. Ini patokan kasar, bukan hasil ukur.');
                $rules[] = __('Jam balik diatur supaya kamu tiba di basecamp :n menit sebelum matahari terbenam.', ['n' => self::BUFFER_MINUTES]);
            } else {
                $rules[] = __('Jalur ini tidak berakhir di puncak, jadi waktu jalan dihitung sekali jalan sampai ujung jalur, dengan batas aman :n menit sebelum matahari terbenam.', ['n' => self::BUFFER_MINUTES]);
            }
            $rules[] = __('Jam matahari dihitung dari tanggal dan lokasi basecamp. Di lereng yang tertutup punggungan, gelap datang lebih cepat.');
            $rules[] = __('Semua jam adalah perkiraan dalam WIB. Kondisi badan, cuaca, dan beban bisa mengubahnya.');

            $out = [
                'returns'    => $returns,
                'rows'       => $rows,
                'status'     => $status,
                'dark_start' => $schedule['dark_start']
                    ? __('Kamu mulai sebelum matahari terbit (:t). Nyalakan senter kepala dari awal.', ['t' => $clock($schedule['sunrise'])])
                    : null,
                // Machine-readable, for the app to offer the return time to "Bagikan lokasi online".
                'back_at'    => ($returns ? $schedule['back'] : $schedule['top'])->toIso8601String(),
                'rules'      => $rules,
            ];
        }
        $share[] = $planUrl;

        $packing = [];
        foreach ($this->packing($route, $schedule) as $key => $label) {
            $packing[] = ['key' => $key, 'label' => $label];
        }

        return [
            'route'      => ['id' => $route->id, 'name' => $route->name],
            'input'      => ['date' => $input['date']->format('Y-m-d'), 'start' => $input['start'], 'pace' => $input['pace']],
            'date_text'  => $dateText,
            'paces'      => [
                ['key' => 'cepat', 'label' => __('Cepat: hampir tanpa berhenti (waktu Naismith)')],
                ['key' => 'biasa', 'label' => __('Biasa: dengan istirahat singkat (Naismith + 25%)')],
                ['key' => 'santai', 'label' => __('Santai: rombongan besar atau pemula (Naismith + 50%)')],
            ],
            'max_date'   => Carbon::now(RouteConditionsService::TIMEZONE)->startOfDay()->addDays(self::MAX_DAYS_AHEAD)->format('Y-m-d'),
            'schedule'   => $out,
            'no_schedule' => $out ? null : __('Jalur ini belum punya perkiraan waktu, jadi jadwal belum bisa dihitung. Daftar bawaan dan cuaca di bawah tetap bisa dipakai.'),
            'packing'    => $packing,
            'share_text' => implode("\n", $share),
            'url'        => $planUrl,
        ];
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
