<?php

namespace Tests\Feature;

use App\Models\HikingRoute;
use App\Models\TrailReport;
use App\Models\User;
use App\Services\BadgeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

/** Trail condition reports: filed by a hiker, shown after an admin approves, hidden once old. */
class TrailReportTest extends TestCase
{
    use RefreshDatabase;

    private function route(): HikingRoute
    {
        return HikingRoute::create(['name' => 'Gunung Merbabu via Selo', 'gpx_file_path' => 'gpx_files/x.gpx', 'distance_km' => 11.1,
            'elevation_gain_m' => 1424, 'naismith_duration_hour' => 5.2, 'route_coordinates' => [[-7.45, 110.43], [-7.46, 110.44]]]);
    }

    public function test_a_report_waits_for_the_admin_and_then_shows_on_the_route_page(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $route = $this->route();
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $url = route('routes.trail-reports.store', $route);
        $note = 'Pohon tumbang setelah pos 2, bisa dilewati lewat sisi kiri.';

        $this->post($url, [])->assertRedirect(route('login'));
        $this->get(route('routes.show', $route))->assertOk()->assertSee('Laporan Kondisi Jalur')->assertSee('Belum ada laporan dalam 60 hari terakhir.');

        // Too old, in the future, too short: nothing is stored.
        $this->actingAs($user)->post($url, ['hiked_on' => now()->subDays(90)->toDateString(), 'state' => 'caution', 'note' => $note])->assertSessionHasErrorsIn('trailReport', 'hiked_on');
        $this->actingAs($user)->post($url, ['hiked_on' => now()->addDay()->toDateString(), 'state' => 'caution', 'note' => $note])->assertSessionHasErrorsIn('trailReport', 'hiked_on');
        $this->actingAs($user)->post($url, ['hiked_on' => now()->toDateString(), 'state' => 'bagus', 'note' => 'pendek'])->assertSessionHasErrorsIn('trailReport', ['state', 'note']);
        $this->assertSame(0, TrailReport::count());

        $this->actingAs($user)->post($url, ['hiked_on' => now()->subDays(2)->toDateString(), 'state' => 'caution', 'water' => 'dry', 'note' => $note])
            ->assertRedirect(route('routes.show', $route) . '#laporan-jalur')->assertSessionHas('success');
        $report = TrailReport::sole();
        $this->assertSame(TrailReport::PENDING, $report->status);

        // Not public yet; the sender sees it is waiting and cannot file a second one.
        $this->actingAs($user)->get(route('routes.show', $route))->assertDontSee($note)->assertSee('menunggu tinjauan admin');
        $this->actingAs($user)->post($url, ['hiked_on' => now()->toDateString(), 'state' => 'open', 'note' => $note])->assertSessionHas('error');
        $this->assertSame(1, TrailReport::count());
        $this->assertFalse(collect(app(BadgeService::class)->forUser($user)['badges'])->firstWhere('key', 'reports-1')['earned']);

        // Only an admin decides.
        $this->actingAs($user)->post(route('admin.trail-reports.approve', $report))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.trail-reports'))->assertOk()->assertSee($note);
        $this->actingAs($admin)->post(route('admin.trail-reports.approve', $report))->assertRedirect(route('admin.trail-reports'));
        $this->assertSame(TrailReport::APPROVED, $report->fresh()->status);
        $this->actingAs($admin)->post(route('admin.trail-reports.reject', $report), ['review_note' => 'x'])->assertSessionHas('error');

        auth()->logout();
        $this->get(route('routes.show', $route))->assertOk()->assertSee($note)->assertSee('Perlu hati-hati')->assertSee('Sumber air kering')->assertSee($user->name);

        // The reporter gets the badge, and it shows on a profile without any certificate.
        $record = app(BadgeService::class)->forUser($user);
        $this->assertSame(1, $record['stats']['reports']);
        $this->assertTrue(collect($record['badges'])->firstWhere('key', 'reports-1')['earned']);
        $this->get('/u/' . $user->id)->assertOk()->assertSee('Pelapor jalur');

        // An old hike no longer says anything about the trail today.
        $report->update(['hiked_on' => now()->subDays(61)->toDateString()]);
        $this->get(route('routes.show', $route))->assertOk()->assertDontSee($note);
    }

    public function test_a_rejected_report_stays_hidden_and_tells_the_sender_why(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $route = $this->route();
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $report = TrailReport::create(['user_id' => $user->id, 'hiking_route_id' => $route->id, 'hiked_on' => now()->toDateString(), 'state' => 'closed', 'note' => 'Jalur ditutup, kata teman saya begitu.']);

        $this->actingAs($admin)->post(route('admin.trail-reports.reject', $report), [])->assertSessionHasErrors('review_note');
        $this->actingAs($admin)->post(route('admin.trail-reports.reject', $report), ['review_note' => 'Laporan harus dari pendakian sendiri.'])->assertRedirect(route('admin.trail-reports'));
        $this->assertSame(TrailReport::REJECTED, $report->fresh()->status);

        $this->actingAs($user)->get(route('routes.show', $route))->assertOk()->assertDontSee('kata teman saya')->assertSee('Laporan harus dari pendakian sendiri.')->assertSee('Kirim laporan');

        $this->actingAs($admin)->delete(route('admin.trail-reports.destroy', $report))->assertRedirect(route('admin.trail-reports'));
        $this->assertSame(0, TrailReport::count());
    }
}
