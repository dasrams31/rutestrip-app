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
}
