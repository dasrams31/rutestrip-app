<?php

namespace Tests\Feature;

use App\Models\HikingRoute;
use App\Models\TrailReport;
use App\Models\User;
use App\Services\TripPlanService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Rencana pendakian": GET /routes/{route}/rencana (TripPlanService, TripPlanController). */
class TripPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.python.auto_index' => false]);
        Carbon::setTestNow(Carbon::parse('2026-12-13 09:00', 'Asia/Jakarta'));
    }

    private function route(array $extra = []): HikingRoute
    {
        return HikingRoute::create($extra + [
            'name' => 'Mt. Merbabu via Selo', 'gpx_file_path' => 'gpx_files/test.gpx', 'distance_km' => 11.1,
            'elevation_gain_m' => 1424, 'naismith_duration_hour' => 4.0,
            'narrative_text' => 'Jalur dengan ketinggian dari 1800m hingga 3142m.',
            'route_coordinates' => [[-7.45, 110.43, 1800], [-7.44, 110.44, 3142]],
        ]);
    }

    private function schedule(HikingRoute $route, string $start = '06:00', string $pace = 'cepat'): ?array
    {
        return app(TripPlanService::class)->schedule($route, Carbon::parse('2026-12-20', 'Asia/Jakarta'), $start, $pace);
    }

    public function test_schedule_follows_the_printed_rules(): void
    {
        $s = $this->schedule($this->route());

        $this->assertSame(240, $s['up_minutes']);            // Naismith 4 h, pace "cepat"
        $this->assertSame(160, $s['down_minutes']);          // two thirds of the way up
        $this->assertSame('10:00', $s['top']->format('H:i'));
        $this->assertSame('12:40', $s['back']->format('H:i'));

        // Sunset on Java in December is a little before 18:00 WIB, sunrise a little after 05:00.
        $this->assertSame('Asia/Jakarta', $s['sunset']->timezoneName);
        $this->assertTrue($s['sunset']->format('H:i') > '17:20' && $s['sunset']->format('H:i') < '18:20', $s['sunset']->format('H:i'));
        $this->assertTrue($s['sunrise']->format('H:i') > '04:50' && $s['sunrise']->format('H:i') < '05:40', $s['sunrise']->format('H:i'));

        // Turn around so that the way down ends 60 minutes before sunset.
        $this->assertSame($s['sunset']->copy()->subMinutes(160 + 60)->format('H:i'), $s['turn']->format('H:i'));
        $this->assertSame($s['turn']->copy()->subMinutes(240)->format('H:i'), $s['latest_start']->format('H:i'));
        $this->assertGreaterThan(0, $s['spare_minutes']);
        $this->assertFalse($s['dark_start']);
    }

    public function test_pace_stretches_the_walk_and_a_late_start_is_flagged(): void
    {
        $route = $this->route();

        $this->assertSame(300, $this->schedule($route, '06:00', 'biasa')['up_minutes']);
        $this->assertSame(360, $this->schedule($route, '06:00', 'santai')['up_minutes']);

        $late = $this->schedule($route, '13:00', 'santai');
        $this->assertLessThan(0, $late['spare_minutes']);
        $this->assertTrue($this->schedule($route, '03:30')['dark_start']);
    }

    public function test_a_route_that_does_not_end_on_a_summit_has_no_way_down(): void
    {
        $s = $this->schedule($this->route(['summit_route' => false]));

        $this->assertFalse($s['returns']);
        $this->assertSame(0, $s['down_minutes']);
        $this->assertSame($s['top']->format('H:i'), $s['back']->format('H:i'));
        $this->assertSame($s['sunset']->copy()->subMinutes(60)->format('H:i'), $s['turn']->format('H:i'));
    }

    public function test_no_walking_time_or_no_coordinates(): void
    {
        $this->assertNull($this->schedule($this->route(['naismith_duration_hour' => null])));

        $s = $this->schedule($this->route(['route_coordinates' => null]));
        $this->assertNull($s['sunset']);
        $this->assertNull($s['turn']);
        $this->assertNull($s['spare_minutes']);
    }

    public function test_wrong_input_falls_back_to_tomorrow_six_oclock_normal_pace(): void
    {
        $plans = app(TripPlanService::class);

        foreach ([[null, null, null], ['kemarin', '25:99', 'lari'], ['2026-02-31', '6:00', ''], ['2026-12-01', '06:00:00', 'BIASA'], ['2029-01-01', 'x', 'x']] as $bad) {
            $in = $plans->input(...$bad);
            $this->assertSame(['2026-12-14', '06:00', 'biasa'], [$in['date']->format('Y-m-d'), $in['start'], $in['pace']], json_encode($bad));
        }

        $in = $plans->input('2026-12-13', '04:30', 'santai'); // today is allowed
        $this->assertSame(['2026-12-13', '04:30', 'santai'], [$in['date']->format('Y-m-d'), $in['start'], $in['pace']]);
    }

    public function test_packing_list_grows_with_the_route(): void
    {
        $plans = app(TripPlanService::class);
        $low = $this->route(['name' => 'Bukit Kecil', 'naismith_duration_hour' => 1.0, 'narrative_text' => 'ketinggian dari 900m hingga 1200m.']);
        $high = $this->route(['naismith_duration_hour' => 6.5]);

        $short = $plans->packing($low, $this->schedule($low));
        $long = $plans->packing($high, $this->schedule($high));

        $this->assertArrayHasKey('lampu', $short);
        $this->assertArrayNotHasKey('puncak', $short);
        $this->assertArrayNotHasKey('kemah', $short);
        $this->assertArrayHasKey('puncak', $long);
        $this->assertArrayHasKey('kemah', $long);
    }

    public function test_plan_page_shows_the_schedule_and_can_be_shared(): void
    {
        $route = $this->route();
        $s = $this->schedule($route, '06:00', 'biasa');

        $res = $this->get(route('routes.plan', [$route, 'tanggal' => '2026-12-20', 'mulai' => '06:00', 'tempo' => 'biasa']));

        $res->assertOk()
            ->assertSee('Rencana pendakian')
            ->assertSee('Mt. Merbabu via Selo')
            ->assertSee('Minggu, 20 Desember 2026')
            ->assertSee('06.00')
            ->assertSee($s['top']->format('H.i'))
            ->assertSee($s['turn']->format('H.i'))
            ->assertSee('id="jam-balik"', false)
            ->assertSee('data-state="ok"', false)
            ->assertSee('<meta name="robots" content="noindex, follow"', false)
            ->assertSee('https://wa.me/?text=', false)
            ->assertSee(rawurlencode('Jam balik paling lambat: ' .$s['turn']->format('H.i')), false)
            ->assertSee(rawurlencode('tanggal=2026-12-20'), false)
            // 20 December is a week ahead: outside the three forecast days.
            ->assertSee('Prakiraan untuk tanggal ini belum ada.')
            ->assertSee('Belum ada laporan dalam 60 hari terakhir.')
            ->assertDontSee('—');
    }

    public function test_plan_page_warns_about_a_late_start_and_loads_the_forecast_for_near_dates(): void
    {
        $route = $this->route();

        $this->get(route('routes.plan', [$route, 'tanggal' => '2026-12-14', 'mulai' => '13:00', 'tempo' => 'santai']))
            ->assertOk()
            ->assertSee('data-state="late"', false)
            ->assertSee('Jam mulai ini terlalu siang.')
            ->assertSee('planWeather(', false)
            ->assertDontSee('Prakiraan untuk tanggal ini belum ada.');
    }

    public function test_plan_page_works_without_any_input_and_for_a_route_without_times(): void
    {
        $this->get(route('routes.plan', $this->route()))->assertOk()->assertSee('value="2026-12-14"', false)->assertSee('value="06:00"', false);

        $bare = HikingRoute::create(['name' => 'Jalur Baru', 'gpx_file_path' => 'gpx_files/x.gpx']);
        $this->get(route('routes.plan', $bare))->assertOk()
            ->assertSee('Jalur ini belum punya perkiraan waktu')
            ->assertSee('Daftar bawaan')
            ->assertDontSee('id="jam-balik"', false);
    }

    public function test_plan_page_shows_the_latest_approved_trail_report_and_hides_unpublished_routes(): void
    {
        $route = $this->route();
        $user = User::factory()->create();
        TrailReport::create(['user_id' => $user->id, 'hiking_route_id' => $route->id, 'hiked_on' => '2026-12-10', 'state' => 'caution', 'water' => 'dry', 'note' => 'Jalur licin setelah pos 2, sumber air kering.'])
            ->forceFill(['status' => TrailReport::APPROVED])->save();
        TrailReport::create(['user_id' => $user->id, 'hiking_route_id' => $route->id, 'hiked_on' => '2026-12-12', 'state' => 'closed', 'note' => 'Laporan ini belum disetujui admin sama sekali.']);

        $this->get(route('routes.plan', $route))->assertOk()
            ->assertSee('Perlu hati-hati, sumber air kering.')
            ->assertSee('Jalur licin setelah pos 2')
            ->assertDontSee('belum disetujui admin');

        $hidden = $this->route(['name' => 'Jalur Menunggu', 'review_status' => HikingRoute::PENDING]);
        $this->get('/routes/' . $hidden->id . '/rencana')->assertNotFound();
    }

    public function test_api_plan_says_what_the_web_page_says(): void
    {
        $route = $this->route();
        $query = ['tanggal' => '2026-12-20', 'mulai' => '06:00', 'tempo' => 'biasa'];

        $json = $this->getJson('/api/v1/routes/' . $route->id . '/plan?' . http_build_query($query), ['Accept-Language' => 'id'])->assertOk()->json();
        $page = $this->get(route('routes.plan', [$route] + $query))->assertOk();

        $this->assertSame(['date' => '2026-12-20', 'start' => '06:00', 'pace' => 'biasa'], $json['input']);
        $this->assertSame('Minggu, 20 Desember 2026', $json['date_text']);
        $this->assertSame(['start', 'top', 'back', 'turn', 'sunset'], array_column($json['schedule']['rows'], 'kind'));
        $this->assertSame('ok', $json['schedule']['status']['state']);
        $this->assertSame(['cepat', 'biasa', 'santai'], array_column($json['paces'], 'key'));
        $this->assertSame(route('routes.plan', [$route] + $query), $json['url']);
        $this->assertStringEndsWith($json['url'], $json['share_text']);

        // Every row, the status line, every packing item and every share line is on the web page too.
        foreach ($json['schedule']['rows'] as $row) {
            $page->assertSee($row['time'])->assertSee($row['label']);
        }
        foreach (preg_split('/(?<=\.) /', $json['schedule']['status']['text']) as $sentence) {
            $page->assertSee($sentence);
        }
        foreach ($json['packing'] as $item) {
            $page->assertSee($item['label']);
        }
        foreach ($json['schedule']['rules'] as $rule) {
            $page->assertSee($rule);
        }
        foreach (array_slice(explode("\n", $json['share_text']), 0, -1) as $line) {
            $page->assertSee($line);
        }

        $s = $this->schedule($route, '06:00', 'biasa');
        $this->assertSame($s['back']->toIso8601String(), $json['schedule']['back_at']);
    }

    public function test_api_plan_late_start_english_and_routes_without_times(): void
    {
        $route = $this->route();

        $late = $this->getJson('/api/v1/routes/' . $route->id . '/plan?tanggal=2026-12-14&mulai=13:00&tempo=santai', ['Accept-Language' => 'id'])->assertOk()->json();
        $this->assertSame('late', $late['schedule']['status']['state']);
        $this->assertSame('Jam mulai ini terlalu siang.', $late['schedule']['status']['title']);
        $this->assertNull($late['schedule']['dark_start']);

        $en = $this->getJson('/api/v1/routes/' . $route->id . '/plan?mulai=03:30', ['Accept-Language' => 'en'])->assertOk()->json();
        $this->assertSame('03:30', $en['schedule']['rows'][0]['time']);
        $this->assertStringContainsString('before sunrise', $en['schedule']['dark_start']);
        $this->assertSame('2026-12-14', $en['input']['date']);

        $oneWay = $this->route(['name' => 'Lintas Kawah', 'summit_route' => false]);
        $rows = $this->getJson('/api/v1/routes/' . $oneWay->id . '/plan')->assertOk()->json('schedule.rows');
        $this->assertSame(['start', 'top', 'sunset'], array_column($rows, 'kind'));

        $bare = HikingRoute::create(['name' => 'Jalur Baru', 'gpx_file_path' => 'gpx_files/x.gpx']);
        $none = $this->getJson('/api/v1/routes/' . $bare->id . '/plan')->assertOk()->json();
        $this->assertNull($none['schedule']);
        $this->assertNotEmpty($none['no_schedule']);
        $this->assertNotEmpty($none['packing']);

        $hidden = $this->route(['name' => 'Jalur Menunggu', 'review_status' => HikingRoute::PENDING]);
        $this->getJson('/api/v1/routes/' . $hidden->id . '/plan')->assertNotFound();
        $this->getJson('/api/v1/routes/999999/plan')->assertNotFound();
    }

    public function test_stops_add_rest_on_the_way_up_only(): void
    {
        $plans = app(TripPlanService::class);
        $route = $this->route();
        $day = Carbon::parse('2026-12-20', 'Asia/Jakarta');

        $plain = $plans->schedule($route, $day, '06:00', 'cepat');
        $s = $plans->schedule($route, $day, '06:00', 'cepat', $plans->extras('3', '10', null, null));

        $this->assertSame([], $plain['stops']);
        $this->assertSame(240, $s['walk_minutes']);
        $this->assertSame(30, $s['rest_minutes']);
        $this->assertSame(270, $s['up_minutes']);
        $this->assertSame(160, $s['down_minutes']);          // rests do not stretch the way down
        $this->assertSame('10:30', $s['top']->format('H:i'));

        // Walking time in four equal shares of 60 minutes, 10 minutes of rest at each stop.
        $this->assertSame(['07:00', '08:10', '09:20'], array_map(fn ($stop) => $stop['arrive']->format('H:i'), $s['stops']));
        $this->assertSame(['07:10', '08:20', '09:30'], array_map(fn ($stop) => $stop['leave']->format('H:i'), $s['stops']));
        // The test track climbs evenly from 1800 m to 3142 m: the middle stop is half way up.
        $this->assertSame(2471, $s['stops'][1]['elevation_m']);
        $this->assertEqualsWithDelta(11.1 / 2, $s['stops'][1]['km'], 0.06);
        // The latest start moves with the longer way up.
        $this->assertSame($s['turn']->copy()->subMinutes(270)->format('H:i'), $s['latest_start']->format('H:i'));
    }

    public function test_a_pack_slows_the_walk_by_the_pandolf_equation(): void
    {
        $plans = app(TripPlanService::class);
        $route = $this->route(['average_grade_pct' => 12.8]);

        $this->assertSame(1.0, $plans->loadFactor($route, 60, 0));

        // By hand: V0 = 11100 m / 14400 s; with W 60, L 12, G 12.8, n 1.2 the loaded speed
        // solves 1.5 V^2 + 4.48 V = target.
        $v0 = 11100 / 14400;
        $target = (1.2 * 60 * (1.5 * $v0 ** 2 + 0.35 * $v0 * 12.8) - 2 * 72 * (12 / 60) ** 2) / (1.2 * 72);
        $v = (-4.48 + sqrt(4.48 ** 2 + 6 * $target)) / 3;
        $factor = $plans->loadFactor($route, 60, 12);
        $this->assertEqualsWithDelta($v0 / $v, $factor, 0.0001);
        $this->assertGreaterThan(1.1, $factor);
        $this->assertLessThan(1.3, $factor);

        // Heavier pack, slower walk; an absurd load stops at the cap.
        $this->assertGreaterThan($factor, $plans->loadFactor($route, 60, 20));
        $this->assertSame(TripPlanService::MAX_LOAD_FACTOR, $plans->loadFactor($route, 35, 40));

        $s = $plans->schedule($route, Carbon::parse('2026-12-20', 'Asia/Jakarta'), '06:00', 'cepat', $plans->extras(null, null, '12', '60'));
        $this->assertSame((int) round(240 * $factor), $s['walk_minutes']);
        $this->assertSame($s['walk_minutes'] - 240, $s['load_minutes']);
        $this->assertEqualsWithDelta(0.2, $s['load_share'], 0.0001);
    }

    public function test_wrong_extras_fall_back_to_no_stops_and_no_load(): void
    {
        $plans = app(TripPlanService::class);

        foreach ([[null, null, null, null], ['-1', '999', 'berat', '10'], ['11', '61', '41', '151'], ['2.5', '', [], '1e2']] as $bad) {
            $this->assertSame(['stops' => 0, 'rest' => 10, 'load' => 0, 'weight' => 60], $plans->extras(...$bad), json_encode($bad));
        }
        $this->assertSame(['stops' => 4, 'rest' => 0, 'load' => 15, 'weight' => 72], $plans->extras('4', '0', '15', '72'));
    }

    public function test_plan_page_shows_the_stops_and_the_load(): void
    {
        $route = $this->route(['average_grade_pct' => 12.8]);

        $plain = $this->get(route('routes.plan', [$route, 'tanggal' => '2026-12-20', 'mulai' => '06:00', 'tempo' => 'cepat']))->assertOk();
        $plain->assertSee('name="pos"', false)->assertSee('name="beban"', false)
            ->assertDontSee('data-stop=', false)->assertDontSee('id="plan-load"', false)
            ->assertDontSee('Letak pos resmi belum ada di data jalur.');

        $this->get(route('routes.plan', [$route, 'tanggal' => '2026-12-20', 'mulai' => '06:00', 'tempo' => 'cepat', 'pos' => 3, 'istirahat' => 10, 'beban' => 15, 'berat' => 60]))
            ->assertOk()
            ->assertSee('data-stop="3"', false)->assertDontSee('data-stop="4"', false)
            ->assertSee('Perkiraan tiba di pos 1')
            ->assertSee('istirahat 10 menit, lanjut jalan')
            ->assertSee('ketinggian 2.471 m')
            ->assertSee('id="plan-load"', false)
            ->assertSee('Beban tas 15 kg.')
            ->assertSee('Itu 25% dari berat badanmu (60 kg)')
            ->assertSee('Patokan umum pendaki')
            ->assertSee('Letak pos resmi belum ada di data jalur.')
            ->assertSee('persamaan Pandolf (1977)')
            // The link to share keeps the extra inputs.
            ->assertSee(rawurlencode('pos=3'), false)->assertSee(rawurlencode('beban=15'), false)
            ->assertDontSee('—');
    }

    public function test_route_page_links_to_the_plan(): void
    {
        $route = $this->route();

        $this->get(route('routes.show', $route))->assertOk()
            ->assertSee('<a href="' . route('routes.plan', $route) . '" id="plan-link"', false)
            ->assertSee('Buat rencana pendakian');
    }
}
