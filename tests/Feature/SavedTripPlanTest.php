<?php

namespace Tests\Feature;

use App\Models\HikingRoute;
use App\Models\TripPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Simpan rencana": a signed-in hiker keeps the inputs of a trip plan (TripPlan, TripPlanController). */
class SavedTripPlanTest extends TestCase
{
    use RefreshDatabase;

    private const PLAN = ['tanggal' => '2026-12-27', 'mulai' => '05:00', 'tempo' => 'biasa', 'pos' => 4, 'istirahat' => 15, 'beban' => 12, 'berat' => 70];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.python.auto_index' => false]);
        Carbon::setTestNow(Carbon::parse('2026-12-13 09:00', 'Asia/Jakarta'));
    }

    private function route(string $name = 'Mt. Merbabu via Selo'): HikingRoute
    {
        return HikingRoute::create([
            'name' => $name, 'gpx_file_path' => 'gpx_files/test.gpx', 'distance_km' => 11.1,
            'elevation_gain_m' => 1424, 'naismith_duration_hour' => 4.0,
            'narrative_text' => 'Jalur dengan ketinggian dari 1800m hingga 3142m.',
            'route_coordinates' => [[-7.45, 110.43, 1800], [-7.44, 110.44, 3142]],
        ]);
    }

    public function test_guest_sees_a_sign_in_link_and_cannot_save(): void
    {
        $route = $this->route();

        $this->get(route('routes.plan', [$route] + self::PLAN))->assertOk()
            ->assertSee('Masuk untuk menyimpan')
            ->assertSee(e(route('routes.plan.login', [$route] + self::PLAN)), false)
            ->assertDontSee('Simpan ke akunku');

        $this->post(route('routes.plan.store', $route), self::PLAN)->assertRedirect(route('login'));
        $this->get(route('routes.plan.login', [$route] + self::PLAN))->assertRedirect(route('login'));
        $this->assertSame(0, TripPlan::count());
    }

    public function test_after_signing_in_the_guest_link_leads_back_to_the_same_plan(): void
    {
        $route = $this->route();

        $this->actingAs(User::factory()->create())
            ->get(route('routes.plan.login', [$route] + self::PLAN))
            ->assertRedirect(route('routes.plan', [$route] + self::PLAN));
    }

    public function test_signed_in_hiker_saves_a_plan_once(): void
    {
        $route = $this->route();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('routes.plan', [$route] + self::PLAN))->assertOk()->assertSee('Simpan ke akunku');

        $this->actingAs($user)->post(route('routes.plan.store', $route), self::PLAN)
            ->assertRedirect(route('routes.plan', [$route] + self::PLAN))
            ->assertSessionHas('plan_saved');
        $this->actingAs($user)->post(route('routes.plan.store', $route), self::PLAN)->assertSessionHas('plan_saved');

        $this->assertSame(1, TripPlan::count());
        $plan = TripPlan::first();
        $this->assertSame($user->id, $plan->user_id);
        $this->assertSame($route->id, $plan->hiking_route_id);
        $this->assertSame(self::PLAN, $plan->planQuery());

        // The page now says it is saved instead of offering the button again.
        $this->actingAs($user)->get(route('routes.plan', [$route] + self::PLAN))->assertOk()
            ->assertSee('data-plan-saved', false)->assertDontSee('Simpan ke akunku');
        // Another start time is another plan.
        $this->actingAs($user)->get(route('routes.plan', [$route] + ['mulai' => '06:00'] + self::PLAN))->assertSee('Simpan ke akunku');
    }

    public function test_wrong_values_are_saved_as_the_defaults_of_the_page(): void
    {
        $route = $this->route();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('routes.plan.store', $route), ['tanggal' => 'besok', 'mulai' => '99:99', 'tempo' => 'lari', 'pos' => 99, 'beban' => -3])
            ->assertSessionHas('plan_saved');

        $plan = TripPlan::first();
        $this->assertSame(['tanggal', 'mulai', 'tempo'], array_keys($plan->planQuery()));
        $this->assertSame(0, $plan->stops);
        $this->assertSame(0, $plan->load);
    }

    public function test_a_hiker_keeps_at_most_twenty_plans(): void
    {
        $route = $this->route();
        $user = User::factory()->create();
        foreach (range(1, TripPlan::MAX_PER_USER) as $day) {
            TripPlan::create(['user_id' => $user->id, 'hiking_route_id' => $route->id, 'hike_date' => sprintf('2027-01-%02d', $day), 'start' => '06:00', 'pace' => 'biasa']);
        }

        $this->actingAs($user)->post(route('routes.plan.store', $route), self::PLAN)->assertSessionHas('plan_full');
        $this->assertSame(TripPlan::MAX_PER_USER, TripPlan::count());
    }

    public function test_dashboard_lists_the_plans_with_the_coming_ones_first(): void
    {
        $user = User::factory()->create();
        $merbabu = $this->route();
        $prau = $this->route('Mt. Prau via Patak Banteng');
        TripPlan::create(['user_id' => $user->id, 'hiking_route_id' => $prau->id, 'hike_date' => '2026-12-01', 'start' => '03:00', 'pace' => 'cepat']);
        $coming = TripPlan::create(['user_id' => $user->id, 'hiking_route_id' => $merbabu->id, 'hike_date' => '2026-12-27', 'start' => '05:00', 'pace' => 'biasa', 'stops' => 4, 'rest' => 15, 'load' => 12, 'weight' => 70]);
        TripPlan::create(['user_id' => User::factory()->create()->id, 'hiking_route_id' => $prau->id, 'hike_date' => '2026-12-30', 'start' => '04:44', 'pace' => 'santai']);

        $this->actingAs($user)->get(route('user.dashboard'))->assertOk()
            ->assertSeeInOrder(['Rencana tersimpan', 'Mt. Merbabu via Selo', '4 pos', 'tas 12 kg', 'Mt. Prau via Patak Banteng', 'Tanggal sudah lewat'])
            ->assertSee(e(route('routes.plan', [$merbabu] + $coming->planQuery())), false)
            ->assertDontSee('04.44');

        $this->actingAs(User::factory()->create())->get(route('user.dashboard'))->assertOk()->assertSee('Belum ada rencana tersimpan.');
    }

    public function test_only_the_owner_deletes_a_plan(): void
    {
        $user = User::factory()->create();
        $plan = TripPlan::create(['user_id' => $user->id, 'hiking_route_id' => $this->route()->id, 'hike_date' => '2026-12-27', 'start' => '05:00', 'pace' => 'biasa']);

        $this->actingAs(User::factory()->create())->delete(route('user.plans.destroy', $plan->id))->assertNotFound();
        $this->assertSame(1, TripPlan::count());

        $this->actingAs($user)->delete(route('user.plans.destroy', $plan->id))->assertRedirect(route('user.dashboard'));
        $this->assertSame(0, TripPlan::count());
    }
}
