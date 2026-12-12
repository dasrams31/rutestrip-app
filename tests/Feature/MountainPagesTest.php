<?php

namespace Tests\Feature;

use App\Models\HikingRoute;
use App\Services\MountainService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Mountain pages: routes grouped by mountain, with no table of their own. */
class MountainPagesTest extends TestCase
{
    use RefreshDatabase;

    private function route(string $name, float $km, int $gain, int $top, array $start, array $extra = []): HikingRoute
    {
        $route = HikingRoute::create([
            'name' => $name, 'gpx_file_path' => 'gpx_files/x.gpx', 'distance_km' => $km, 'elevation_gain_m' => $gain,
            'naismith_duration_hour' => $km / 4 + $gain / 600, 'average_grade_pct' => round($gain / ($km * 10), 1),
            'narrative_text' => "Jalur dengan ketinggian dari 1500m hingga {$top}m.", 'route_coordinates' => [$start, [$start[0] + 0.01, $start[1] + 0.01]],
        ]);
        // Province and regency are filled by the import, not mass assignable.
        $route->forceFill($extra + ['province' => 'Jawa Tengah', 'regency' => 'Boyolali'])->save();

        return $route;
    }

    public function test_routes_are_grouped_into_mountains(): void
    {
        $this->route('Mt. Merbabu via Selo', 11.1, 1424, 3142, [-7.45, 110.43]);
        $this->route('Gunung Merbabu via Wekas', 6.0, 1300, 3120, [-7.42, 110.42], ['regency' => 'Magelang']);
        $this->route('Gunung Andong via Sawit', 3.0, 500, 1726, [-7.39, 110.37]);
        $this->route('Gunung Arjuna via Lawang', 9.0, 1900, 3339, [-7.77, 112.59], ['province' => 'Jawa Timur', 'regency' => 'Malang']);
        $this->route('Gunung Arjuno via Cangar', 7.4, 1444, 3322, [-7.75, 112.55], ['province' => 'Jawa Timur', 'regency' => 'Kota Batu']);
        HikingRoute::create(['name' => 'Gunung Rahasia via Belum Terbit', 'gpx_file_path' => 'gpx_files/y.gpx', 'distance_km' => 5, 'elevation_gain_m' => 500,
            'naismith_duration_hour' => 2, 'review_status' => 'pending']);
        // A peak of the same massif is listed under its mountain, and its old address moves there.
        $this->route('Gunung Lawu Tahura', 5.0, 900, 2100, [-7.66, 111.15], ['regency' => 'Karanganyar']);
        $this->route('Mt. Lawu via Cetho', 8.0, 1700, 3265, [-7.60, 111.16], ['regency' => 'Karanganyar']);
        Cache::flush();

        $mountains = app(MountainService::class);
        $this->assertSame(['andong', 'arjuno', 'lawu', 'merbabu'], $mountains->all()->keys()->all());
        $this->assertSame(2, $mountains->find('lawu')['routes']);
        $this->get('/gunung/lawu-tahura')->assertRedirect(route('mountains.show', 'lawu'));
        $merbabu = $mountains->find('merbabu');
        $this->assertSame('Gunung Merbabu', $merbabu['name']);
        $this->assertSame(2, $merbabu['routes']);
        $this->assertSame(3142, $merbabu['highest_m']);
        $this->assertEqualsCanonicalizing(['Boyolali', 'Magelang'], $merbabu['regencies']);
        $this->assertSame(2, $mountains->find('arjuno')['routes']);
        $this->assertSame('andong', $mountains->nearby($merbabu)[0]['slug']);

        $this->get('/gunung')->assertOk()->assertSee('Gunung Merbabu')->assertSee('Gunung Arjuno')->assertDontSee('Gunung Rahasia');

        // Easiest route first, each with its figures and a link to the route page.
        $this->get('/gunung/merbabu')->assertOk()
            ->assertSeeInOrder(['Gunung Merbabu via Wekas', 'Mt. Merbabu via Selo'])
            ->assertSee('3.142')->assertSee('Paling pendek')->assertSee('Gunung Andong')->assertSee(route('certificates.create'));
        $this->get('/gunung/rahasia')->assertNotFound();
        $this->get('/gunung/tidak-ada')->assertNotFound();

        $this->get('/sitemap.xml')->assertOk()->assertSee(route('mountains.show', 'merbabu'));
        $this->get(route('routes.show', HikingRoute::where('name', 'Mt. Merbabu via Selo')->first()))->assertOk()->assertSee(route('mountains.show', 'merbabu'));
    }
}
