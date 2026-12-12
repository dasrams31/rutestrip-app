<?php

namespace Tests\Feature;

use App\Models\HikingRoute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** The page that lists every RuteStrip service, at /layanan or on a domain of its own. */
class HubPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_lists_every_service_with_a_link(): void
    {
        HikingRoute::create(['name' => 'Gunung Merbabu via Selo', 'gpx_file_path' => 'gpx_files/x.gpx', 'distance_km' => 11.1,
            'elevation_gain_m' => 1424, 'naismith_duration_hour' => 5.2]);
        Cache::flush();

        $this->get('/layanan')->assertOk()
            ->assertSee('RuteStrip Portal')->assertSee('Sebelum berangkat')->assertSee('Di jalur')->assertSee('Setelah turun')->assertSee('Aplikasi Android')->assertSee('AI Chat')->assertSee('Sertifikat pendakian')
            ->assertSee('https://app.rutestrip.ai.id/', false)->assertSee(route('certificates.index'), false)
            ->assertSee('index, follow', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('hub'));
    }

    public function test_on_its_own_domain_it_is_the_only_page(): void
    {
        config(['services.hub.host' => 'hub.test', 'app.url' => 'http://localhost']);
        $this->app['router']->setRoutes(new \Illuminate\Routing\RouteCollection());
        \Illuminate\Support\Facades\Route::middleware('web')->group(base_path('routes/web.php'));
        $this->app['router']->getRoutes()->refreshNameLookups();
        Cache::flush();

        $this->get('http://hub.test/')->assertOk()->assertSee('id="hub-title"', false)->assertSee('<link rel="canonical" href="http://hub.test">', false);
        $this->get('http://www.hub.test/')->assertRedirect('https://hub.test/');
        $this->get('http://hub.test/routes')->assertRedirect('http://localhost/routes');
        $this->get('http://hub.test/robots.txt')->assertOk()->assertSee('Sitemap: http://hub.test/sitemap.xml')->assertDontSee('/admin');
        $this->get('http://hub.test/sitemap.xml')->assertOk()->assertSee('<loc>http://hub.test</loc>', false)->assertDontSee('/routes');

        // The main site keeps its home page and sends /layanan to the domain.
        $this->get('http://localhost/')->assertOk()->assertDontSee('id="hub-title"', false);
        $this->get('http://localhost/layanan')->assertRedirect('https://hub.test');
    }
}
