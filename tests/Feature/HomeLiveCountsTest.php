<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\HikingRoute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Home page: registered accounts and issued certificates, counted fresh and served as JSON too. */
class HomeLiveCountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_counts_accounts_and_issued_certificates_only(): void
    {
        $route = HikingRoute::create([
            'name' => 'Mt. Merbabu via Selo', 'gpx_file_path' => 'gpx_files/test.gpx', 'distance_km' => 11.1,
            'elevation_gain_m' => 1424, 'naismith_duration_hour' => 5.9, 'route_coordinates' => [[-7.45, 110.43, 1800], [-7.44, 110.44, 3100]],
        ]);
        $users = User::factory()->count(3)->create(['role' => 'user']);
        foreach ([Certificate::APPROVED, Certificate::APPROVED, Certificate::PENDING, Certificate::REJECTED] as $i => $status) {
            Certificate::create([
                'code' => 'RS-HITUNG' . ($i + 2), 'user_id' => $users[0]->id, 'hiking_route_id' => $route->id, 'route_name' => $route->name,
                'hiker_name' => 'Peserta Contoh', 'hiked_on' => now()->subDays(3)->toDateString(), 'photo_path' => 'certificates/x.jpg',
                'photo_public' => false, 'status' => $status,
            ]);
        }

        $this->get('/angka-terkini')->assertOk()->assertExactJson(['users' => 3, 'certificates' => 2]);

        $html = $this->get('/')->assertOk()->assertSee('akun terdaftar')->assertSee('sertifikat pendakian terbit')->getContent();
        $this->assertMatchesRegularExpression('/data-live="users">3</', $html);
        $this->assertMatchesRegularExpression('/data-live="certificates">2</', $html);

        // Not from the ten-minute landing cache: a new account shows on the next load.
        User::factory()->create(['role' => 'user']);
        $this->assertMatchesRegularExpression('/data-live="users">4</', $this->get('/')->getContent());
    }
}
