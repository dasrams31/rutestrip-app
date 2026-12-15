<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\HikingRoute;
use App\Models\User;
use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Hike certificates: request with a photo, admin review, public page, deletion. */
class CertificateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function route(): HikingRoute
    {
        return HikingRoute::create([
            'name' => 'Mt. Merbabu via Selo', 'gpx_file_path' => 'gpx_files/test.gpx', 'distance_km' => 11.1,
            'elevation_gain_m' => 1424, 'naismith_duration_hour' => 5.9, 'route_coordinates' => [[-7.45, 110.43, 1800], [-7.44, 110.44, 3100]],
        ]);
    }

    private function form(HikingRoute $route, array $override = []): array
    {
        return $override + [
            'hiking_route_id' => $route->id,
            'hiker_name'      => 'Peserta  Contoh',
            'hiked_on'        => now()->subDays(3)->toDateString(),
            'photo'           => UploadedFile::fake()->image('puncak.jpg', 800, 600),
            'photo_public'    => '1',
            'statement'       => '1',
        ];
    }

    public function test_the_page_is_public_but_a_request_needs_an_account(): void
    {
        $route = $this->route();

        $this->get('/sertifikat/ajukan')->assertOk()->assertSee(route('login'))->assertDontSee('name="photo"', false);
        $this->post('/sertifikat/ajukan', $this->form($route))->assertRedirect(route('login'));
        $this->assertSame(0, Certificate::count());
    }

    public function test_the_landing_page_explains_and_checks_a_code(): void
    {
        $route = $this->route();
        $user = User::factory()->create(['role' => 'user']);

        $this->get('/sertifikat')->assertOk()->assertSee(route('certificates.create'))->assertSee('name="kode"', false)->assertDontSee('name="photo"', false);
        $this->get('/')->assertOk()->assertSee(route('certificates.create'));

        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route));
        $certificate = Certificate::sole();
        auth()->logout();

        // Waiting certificates are not found; issued ones open from the code, lower case or a pasted link.
        $this->get('/sertifikat/cek?kode=' . $certificate->code)->assertRedirect(route('certificates.index') . '#cek')->assertSessionHasErrors('kode');
        $this->get('/sertifikat/cek?kode=')->assertSessionHasErrors('kode');
        $certificate->update(['status' => Certificate::APPROVED, 'reviewed_at' => now()]);
        $this->get('/sertifikat/cek?kode=' . strtolower(substr($certificate->code, 3)))->assertRedirect('/sertifikat/c/' . $certificate->code);
        $this->get('/sertifikat/cek?kode=' . urlencode('https://contoh.test/c/' . $certificate->code))->assertRedirect('/sertifikat/c/' . $certificate->code);
    }

    public function test_the_certificate_host_sends_other_pages_to_the_main_site(): void
    {
        config(['services.certificate.host' => 'certificate.test', 'app.url' => 'https://utama.test']);

        $this->get('http://certificate.test/search?q=merbabu')->assertRedirect('https://utama.test/search?q=merbabu');
        $this->get('http://certificate.test/sertifikat')->assertOk();
        $this->get('http://certificate.test/login')->assertOk();
        $this->get('http://localhost/search')->assertOk();

        // Its own robots.txt and sitemap.xml: the landing page only.
        $this->get('http://certificate.test/robots.txt')->assertOk()->assertSee('Sitemap: http://certificate.test/sitemap.xml')->assertDontSee('/admin');
        $this->get('http://certificate.test/sitemap.xml')->assertOk()->assertSee('<loc>', false)->assertDontSee('/routes');
        $this->get('http://localhost/robots.txt')->assertOk()->assertSee('Disallow: /admin');
    }

    public function test_a_request_needs_the_photo_and_the_statement(): void
    {
        $route = $this->route();
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/sertifikat/ajukan')->assertOk()->assertSee('name="photo"', false)->assertSee($route->name);
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route, ['photo' => null]))->assertSessionHasErrors('photo');
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route, ['statement' => null]))->assertSessionHasErrors('statement');
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route, ['photo' => UploadedFile::fake()->create('catatan.pdf', 20, 'application/pdf')]))->assertSessionHasErrors('photo');
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route, ['hiked_on' => now()->addDay()->toDateString()]))->assertSessionHasErrors('hiked_on');

        $this->assertSame(0, Certificate::count());
    }

    public function test_a_request_waits_for_the_admin_and_then_becomes_public(): void
    {
        $route = $this->route();
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route))->assertRedirect('/sertifikat/ajukan');

        $certificate = Certificate::sole();
        $this->assertSame(Certificate::PENDING, $certificate->status);
        $this->assertSame('Peserta Contoh', $certificate->hiker_name);
        $this->assertSame('Mt. Merbabu via Selo', $certificate->route_name);
        $this->assertMatchesRegularExpression('/^RS-[A-Z2-9]{8}$/', $certificate->code);
        Storage::disk('public')->assertExists($certificate->photo_path);
        $this->assertStringStartsWith('certificates/', $certificate->photo_path);

        // Not public yet: a stranger gets 404, the owner sees the waiting page.
        $url = '/sertifikat/c/' . $certificate->code;
        auth()->logout();
        $this->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'user']))->get($url)->assertNotFound();
        $this->actingAs($user)->get($url)->assertOk()->assertSee('Menunggu ditinjau admin');

        // Review is for admins only.
        $this->actingAs($user)->post('/admin/sertifikat/' . $certificate->code . '/terbitkan')->assertForbidden();
        $this->actingAs($admin)->get('/admin/sertifikat')->assertOk()->assertSee($certificate->code)->assertSee('Tidak ada di foto');
        $this->actingAs($admin)->post('/admin/sertifikat/' . $certificate->code . '/terbitkan')->assertRedirect('/admin/sertifikat');

        $certificate->refresh();
        $this->assertTrue($certificate->isApproved());
        $this->assertSame($admin->id, $certificate->reviewed_by);

        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Peserta Contoh')->assertSee($certificate->code)->assertSee($certificate->photoUrl());
        $this->get('/sertifikat/c/RS-TIDAKADA')->assertNotFound();
    }

    public function test_a_hiker_can_write_the_mountain_and_extra_lines_themselves(): void
    {
        // More than five requests in this test: the request limit is not what is tested here.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $route = $this->route();
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $custom = ['hiking_route_id' => 'custom', 'mountain_name' => ' Gunung  Rinjani ', 'trail_name' => 'Sembalun',
            'summit_elevation_m' => '3726', 'team_name' => 'Rombongan Contoh', 'quote' => "Puncak bukan  tujuan,\npulang yang utama."];

        $this->actingAs($user)->get('/sertifikat/ajukan')->assertOk()->assertSee('value="custom"', false)->assertSee('name="quote"', false);
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route, ['hiking_route_id' => 'custom', 'mountain_name' => '  ']))->assertSessionHasErrors('mountain_name');
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route, ['hiking_route_id' => 'apa-saja']))->assertSessionHasErrors('hiking_route_id');
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route, ['summit_elevation_m' => '9000']))->assertSessionHasErrors('summit_elevation_m');
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route, ['quote' => str_repeat('a', 161)]))->assertSessionHasErrors('quote');
        $this->assertSame(0, Certificate::count());

        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route, $custom))->assertRedirect('/sertifikat/ajukan');
        $certificate = Certificate::sole();
        $this->assertNull($certificate->hiking_route_id);
        $this->assertTrue($certificate->isCustomRoute());
        $this->assertSame('Gunung Rinjani via Sembalun', $certificate->route_name);
        $this->assertSame(3726, $certificate->summit_elevation_m);
        $this->assertSame('Puncak bukan tujuan, pulang yang utama.', $certificate->quote);
        $this->assertNull($certificate->photo_distance_km);

        // The admin sees everything the hiker wrote before it is issued.
        $this->actingAs($admin)->get('/admin/sertifikat')->assertOk()->assertSee('Gunung Rinjani via Sembalun')->assertSee('Puncak bukan tujuan')->assertSee('ditulis sendiri oleh pendaki');
        $this->actingAs($admin)->post('/admin/sertifikat/' . $certificate->code . '/terbitkan');
        auth()->logout();
        $this->get('/sertifikat/c/' . $certificate->code)->assertOk()->assertSee('Gunung Rinjani via Sembalun')->assertSee('3.726 mdpl')->assertSee('bersama Rombongan Contoh')->assertSee('Puncak bukan tujuan, pulang yang utama.');

        // A listed route takes the extra lines too, and ignores a stray custom mountain name.
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route, ['mountain_name' => 'Abaikan', 'quote' => 'Kabut pagi di sabana.']));
        $listed = Certificate::latest('id')->first();
        $this->assertSame($route->id, $listed->hiking_route_id);
        $this->assertSame('Mt. Merbabu via Selo', $listed->route_name);
        $this->assertNull($listed->mountain_name);
        $this->assertSame('Kabut pagi di sabana.', $listed->quote);
    }

    public function test_badges_come_from_issued_certificates_only(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $merbabu = $this->route();
        // Like the real routes: the stored track has no elevation, the GPX file does.
        Storage::disk('public')->put('gpx_files/b.gpx', '<gpx><trk><trkseg><trkpt lat="-7.4" lon="110.4"><ele>1900.2</ele></trkpt><trkpt lat="-7.44" lon="110.44"><ele> 3141.6 </ele></trkpt></trkseg></trk></gpx>');
        $wekas = HikingRoute::create(['name' => 'Gunung Merbabu via Wekas', 'gpx_file_path' => 'gpx_files/b.gpx', 'distance_km' => 9, 'elevation_gain_m' => 1500,
            'naismith_duration_hour' => 5, 'route_coordinates' => [[-7.4, 110.4], [-7.44, 110.44]]]);
        $andong = HikingRoute::create(['name' => 'Gunung Andong via Sawit', 'gpx_file_path' => 'gpx_files/c.gpx', 'distance_km' => 3, 'elevation_gain_m' => 500,
            'naismith_duration_hour' => 2, 'route_coordinates' => [[-7.39, 110.37, 1300], [-7.38, 110.37, 1726]]]);
        $user = User::factory()->create(['role' => 'user']);
        $badges = app(\App\Services\BadgeService::class);
        $earned = fn () => collect($badges->forUser($user)['badges'])->where('earned', true)->pluck('key')->all();

        // A profile without certificates is still a page to visit, with no badges.
        $this->get('/u/' . $user->id)->assertOk()->assertSee('belum punya sertifikat pendakian');
        $this->assertSame([], $earned());

        // Waiting requests earn nothing.
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($merbabu));
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($wekas));
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($andong));
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($merbabu, ['hiking_route_id' => 'custom', 'mountain_name' => 'Gunung Rinjani', 'summit_elevation_m' => '8000']));
        $this->assertSame(4, Certificate::count());
        $this->assertSame([], $earned());

        // Two routes on one mountain are one mountain; the height comes from the track.
        Certificate::whereIn('hiking_route_id', [$merbabu->id, $wekas->id])->update(['status' => Certificate::APPROVED, 'reviewed_at' => now()]);
        $record = $badges->forUser($user);
        $this->assertSame(['certificates' => 2, 'mountains' => 1, 'highest_m' => 3142, 'climb_m' => 2924, 'reports' => 0], $record['stats']);
        $this->assertSame([['name' => 'Gunung Merbabu', 'count' => 2, 'slug' => 'merbabu']], $record['mountains']);
        // Title: two hikes alone would be "Pemula", the 3.142 m route lifts it to the third title.
        $this->assertSame(3, $record['title']['level']);
        $this->assertSame('Pendaki Tangguh', $record['title']['name']);
        $this->assertSame('Petualang', $record['title']['next']['name']);
        $this->assertSame(0, app(\App\Services\BadgeService::class)->forUser(User::factory()->create())['title']['level']);
        $this->assertSame(['first', 'height-2000', 'height-3000'], $earned());

        // A mountain the hiker typed counts as a mountain, but its typed elevation does not.
        Certificate::query()->update(['status' => Certificate::APPROVED, 'reviewed_at' => now()]);
        $record = $badges->forUser($user);
        $this->assertSame(3, $record['stats']['mountains']);
        $this->assertSame(3142, $record['stats']['highest_m']);
        $this->assertSame(['first', 'mountains-3', 'height-2000', 'height-3000'], $earned());

        // Shown on the public profile, on the hiker's own page with what is still open, and under a certificate.
        auth()->logout();
        // One badge per mountain: Merbabu twice, with a link to its page; the typed mountain has no page.
        $this->assertSame(['name' => 'Gunung Rinjani', 'count' => 1, 'slug' => null], collect($record['mountains'])->firstWhere('name', 'Gunung Rinjani'));
        $this->get('/u/' . $user->id)->assertOk()->assertSee('Tiga gunung')->assertSee('Gunung Rinjani')->assertSee('3.142')->assertDontSee('Lima gunung')
            ->assertSee('Didaki 2 kali')->assertSee('Gelar pendaki')->assertSee('Tingkat 3 dari 5')->assertSee(route('mountains.show', 'merbabu'));
        $this->actingAs($user)->get('/sertifikat/ajukan')->assertOk()->assertSee('Tiga gunung')->assertSee('Lima gunung')->assertSee('3 dari 5 gunung');
        $this->get('/sertifikat/c/' . Certificate::first()->code)->assertOk()->assertSee('Badge pendaki ini')->assertSee('Tiga gunung');

        // Deleting a certificate takes its badge along.
        $this->actingAs($user)->delete('/sertifikat/c/' . Certificate::where('mountain_name', 'Gunung Rinjani')->first()->code);
        $this->assertNotContains('mountains-3', $earned());
    }

    public function test_a_rejection_needs_a_reason_and_stays_private(): void
    {
        $route = $this->route();
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route, ['photo_public' => null]));
        $certificate = Certificate::sole();
        $this->assertFalse($certificate->photo_public);

        $this->actingAs($admin)->post('/admin/sertifikat/' . $certificate->code . '/tolak')->assertSessionHasErrors('review_note');
        $this->actingAs($admin)->post('/admin/sertifikat/' . $certificate->code . '/tolak', ['review_note' => 'Wajah tidak terlihat'])->assertRedirect('/admin/sertifikat');
        $this->assertSame(Certificate::REJECTED, $certificate->fresh()->status);

        // A decision is final: a second click changes nothing.
        $this->actingAs($admin)->post('/admin/sertifikat/' . $certificate->code . '/terbitkan');
        $this->assertSame(Certificate::REJECTED, $certificate->fresh()->status);

        auth()->logout();
        $this->get('/sertifikat/c/' . $certificate->code)->assertNotFound();
        $this->actingAs($user)->get('/sertifikat/ajukan')->assertOk()->assertSee('Wajah tidak terlihat');
    }

    public function test_only_the_owner_deletes_a_certificate_and_its_photo(): void
    {
        $route = $this->route();
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route));
        $certificate = Certificate::sole();

        $this->actingAs(User::factory()->create(['role' => 'user']))->delete('/sertifikat/c/' . $certificate->code)->assertNotFound();
        $this->assertSame(1, Certificate::count());

        $this->actingAs($user)->delete('/sertifikat/c/' . $certificate->code)->assertRedirect('/sertifikat/ajukan');
        $this->assertSame(0, Certificate::count());
        Storage::disk('public')->assertMissing($certificate->photo_path);
    }

    public function test_deleting_the_account_takes_the_certificates_along(): void
    {
        Http::fake();
        $route = $this->route();
        $user = User::factory()->create(['role' => 'user', 'password' => 'rahasia-pendaki']);
        $this->actingAs($user)->post('/sertifikat/ajukan', $this->form($route));
        $certificate = Certificate::sole();

        $this->actingAs($user)->delete('/hapus-akun', ['current_password' => 'rahasia-pendaki', 'confirm' => '1'])->assertRedirect('/hapus-akun');

        $this->assertSame(0, Certificate::count());
        Storage::disk('public')->assertMissing($certificate->photo_path);
    }

    public function test_photo_place_is_compared_with_the_route(): void
    {
        $service = app(CertificateService::class);
        $route = $this->route();

        $this->assertSame(0.0, $service->distanceToRoute($route, -7.45, 110.43));
        $far = $service->distanceToRoute($route, -7.80, 110.36); // Yogyakarta
        $this->assertGreaterThan(30, $far);
        $this->assertLessThan(50, $far);

        $none = $service->exif(UploadedFile::fake()->image('tanpa-exif.jpg')->getRealPath());
        $this->assertSame(['lat' => null, 'lng' => null, 'taken_at' => null], $none);
    }

    /** An issued certificate straight in the table, with a real photo file on the disk. */
    private function issued(array $override = [], int $photoW = 800, int $photoH = 600): Certificate
    {
        static $n = 0;
        $n++;
        $path = 'certificates/uji-' . $n . '.jpg';
        Storage::disk('public')->put($path, UploadedFile::fake()->image('puncak.jpg', $photoW, $photoH)->getContent());
        $route = HikingRoute::first() ?? $this->route();

        return Certificate::create($override + [
            'code'            => 'RS-UJI' . str_pad((string) $n, 5, '2', STR_PAD_LEFT),
            'user_id'         => User::factory()->create(['role' => 'user'])->id,
            'hiking_route_id' => $route->id,
            'route_name'      => $route->name,
            'hiker_name'      => 'Peserta Contoh ' . $n,
            'hiked_on'        => now()->subDays(3)->toDateString(),
            'photo_path'      => $path,
            'photo_public'    => true,
            'status'          => Certificate::APPROVED,
            'reviewed_at'     => now()->subMinutes(100 - $n),
        ]);
    }

    public function test_an_issued_certificate_downloads_as_an_image_and_as_a_pdf(): void
    {
        $certificate = $this->issued(['quote' => 'Kabutnya turun pas sampai puncak.'], 600, 900);
        $url = '/sertifikat/c/' . $certificate->code;

        $this->get($url)->assertOk()->assertSee($url . '/unduh"', false)->assertSee('unduh?format=pdf', false);

        $png = $this->get($url . '/unduh')->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'attachment; filename="sertifikat-rutestrip-' . $certificate->code . '.png"');
        $size = getimagesizefromstring($png->getContent());
        $this->assertSame(IMAGETYPE_PNG, $size[2]);
        $this->assertSame(2400, $size[0]);
        $this->assertEqualsWithDelta(1.55, $size[0] / $size[1], 0.01);

        $pdf = $this->get($url . '/unduh?format=pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="sertifikat-rutestrip-' . $certificate->code . '.pdf"')->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith("%%EOF\n", $pdf);
        $this->assertSame(1, substr_count($pdf, '/Type /Page '));
        // The cross-reference table points at the real start of each object.
        preg_match('/startxref\n(\d+)\n/', $pdf, $m);
        $this->assertSame('xref', substr($pdf, (int) $m[1], 4));
        preg_match_all('/^(\d{10}) 00000 n $/m', $pdf, $offsets);
        $this->assertCount(6, $offsets[1]);
        foreach ($offsets[1] as $i => $offset) {
            $this->assertStringStartsWith(($i + 1) . ' 0 obj', substr($pdf, (int) $offset, 12));
        }

        // A hidden photo and a missing photo file still give a whole certificate.
        $certificate->update(['photo_public' => false]);
        $this->get($url . '/unduh')->assertOk();
        $certificate->update(['photo_public' => true]);
        Storage::disk('public')->delete($certificate->photo_path);
        $this->get($url . '/unduh')->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_only_issued_certificates_can_be_downloaded(): void
    {
        $pending = $this->issued(['status' => Certificate::PENDING, 'reviewed_at' => null]);
        $rejected = $this->issued(['status' => Certificate::REJECTED, 'review_note' => 'Foto tidak jelas.']);

        $this->get('/sertifikat/c/' . $pending->code . '/unduh')->assertNotFound();
        $this->actingAs($pending->user)->get('/sertifikat/c/' . $pending->code . '/unduh?format=pdf')->assertNotFound();
        $this->get('/sertifikat/c/' . $rejected->code . '/unduh')->assertNotFound();
        $this->get('/sertifikat/c/RS-TIDAKADA/unduh')->assertNotFound();
    }

    public function test_the_landing_page_shows_the_newest_issued_certificates_once_there_are_three(): void
    {
        $first = $this->issued();
        $second = $this->issued();

        // Two are not enough: the section stays hidden.
        $hiddenWall = '/data-cert-wall[^>]*data-min="3"\s+hidden\s*>/';
        $this->assertMatchesRegularExpression($hiddenWall, $this->get('/sertifikat')->assertOk()->getContent());
        $this->get('/sertifikat/terbaru')->assertOk()->assertJsonCount(2, 'certificates');

        $private = $this->issued(['photo_public' => false]);
        $pending = $this->issued(['status' => Certificate::PENDING, 'reviewed_at' => null]);
        $rejected = $this->issued(['status' => Certificate::REJECTED]);
        $this->get('/sertifikat/terbaru')->assertJsonCount(2, 'certificates');

        $third = $this->issued(['quote' => 'Jalurnya licin, tapi sampai.']);
        $page = $this->get('/sertifikat')->assertOk()->assertSee('Bagikan kenanganmu di RuteStrip');
        $this->assertDoesNotMatchRegularExpression($hiddenWall, $page->getContent());
        foreach ([$first, $second, $third] as $shown) {
            $page->assertSee($shown->code);
        }
        foreach ([$private, $pending, $rejected] as $hidden) {
            $page->assertDontSee($hidden->code);
        }

        // Newest first, and only what the public certificate page shows anyway.
        $feed = $this->get('/sertifikat/terbaru')->assertOk()->assertJsonCount(3, 'certificates');
        $this->assertSame([$third->code, $second->code, $first->code], array_column($feed->json('certificates'), 'code'));
        $this->assertSame(['code', 'url', 'name', 'route', 'date', 'quote', 'photo'], array_keys($feed->json('certificates.0')));
        $this->assertSame('Jalurnya licin, tapi sampai.', $feed->json('certificates.0.quote'));
        $this->assertSame(route('certificates.show', $third), $feed->json('certificates.0.url'));

        // The home page shows the same frames under its certificate section, and may read the list from the other host.
        $this->get('/')->assertOk()->assertSee('data-cert-wall', false)->assertSee($third->code)->assertDontSee($private->code);
        $feed->assertHeader('Access-Control-Allow-Origin', '*');

        // Never more than the wall holds.
        foreach (range(1, 8) as $i) {
            $this->issued();
        }
        $this->get('/sertifikat/terbaru')->assertJsonCount(8, 'certificates');
    }
}
