<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\HikingRoute;
use App\Models\Post;
use App\Models\User;
use App\Services\SsoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Privacy policy, /hapus-akun and DELETE /api/v1/me (AccountDeletionService). */
class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.python.processor_url' => 'http://chat-api.test/processor']);
        Http::fake(['chat-api.test/*' => Http::response(['status' => 'success'])]);
        Storage::fake('public');
    }

    /** A user with a liked and uploaded route, a photo post and a log entry. */
    private function hiker(): array
    {
        $user = User::factory()->create(['role' => 'user', 'password' => 'rahasia-pendaki']);
        $route = HikingRoute::create([
            'name' => 'Mt. Merbabu via Selo', 'gpx_file_path' => 'gpx_files/test.gpx', 'distance_km' => 11.1,
            'elevation_gain_m' => 1424, 'naismith_duration_hour' => 5.9, 'route_coordinates' => [[-7.45, 110.43, 1800], [-7.44, 110.44, 3100]],
        ]);
        $route->forceFill(['uploaded_by' => $user->id])->save();
        $user->favorites()->create(['hiking_route_id' => $route->id]);

        Storage::disk('public')->put('posts/foto.jpg', 'x');
        Post::create(['user_id' => $user->id, 'type' => 'photo', 'body' => 'Pos 2', 'photo_path' => 'posts/foto.jpg']);
        ActivityLog::create(['user_id' => $user->id, 'action' => 'auth.login', 'meta' => ['user_name' => $user->name]]);

        return [$user, $route];
    }

    public function test_both_pages_are_public(): void
    {
        $this->get('/kebijakan-privasi')->assertOk()->assertSee('Google Gemini')->assertSee('/hapus-akun');
        $this->get('/hapus-akun')->assertOk()->assertSee('Yang ikut terhapus')->assertSee(route('login'))->assertDontSee('name="current_password"', false);
    }

    public function test_wrong_password_or_no_tick_deletes_nothing(): void
    {
        [$user] = $this->hiker();

        $this->actingAs($user)->delete('/hapus-akun', ['current_password' => 'salah', 'confirm' => '1'])->assertSessionHasErrors('current_password');
        $this->actingAs($user)->delete('/hapus-akun', ['current_password' => 'rahasia-pendaki'])->assertSessionHasErrors('confirm');

        $this->assertNotNull($user->fresh());
        Http::assertNothingSent();
    }

    public function test_deleting_removes_the_account_and_what_hangs_on_it(): void
    {
        [$user, $route] = $this->hiker();

        $this->actingAs($user)->get('/hapus-akun')->assertOk()->assertSee($user->email)->assertSee('name="current_password"', false);
        $this->actingAs($user)->delete('/hapus-akun', ['current_password' => 'rahasia-pendaki', 'confirm' => '1'])
            ->assertRedirect('/hapus-akun')->assertSessionHas('deleted');

        $this->assertNull(User::find($user->id));
        $this->assertGuest();
        $this->assertSame(0, DB::table('favorites')->count());
        $this->assertSame(0, DB::table('posts')->count());
        Storage::disk('public')->assertMissing('posts/foto.jpg');
        Http::assertSent(fn ($request) => $request->method() === 'DELETE' && $request->url() === 'http://chat-api.test/api/chat/history' && $request->hasHeader('Authorization'));

        // The uploaded route stays, without the uploader.
        $this->assertNull($route->fresh()->uploaded_by);

        // Only a nameless "an account was deleted" entry is left in the log.
        $this->assertSame(0, ActivityLog::whereIn('action', ['auth.login', 'auth.logout'])->count());
        $log = ActivityLog::where('action', 'auth.account_deleted')->sole();
        $this->assertNull($log->user_id);
        $this->assertSame(['chat_history_cleared' => true], $log->meta);
    }

    public function test_an_admin_account_is_not_deleted_here(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'rahasia-admin']);

        $this->actingAs($admin)->delete('/hapus-akun', ['current_password' => 'rahasia-admin', 'confirm' => '1'])->assertSessionHasErrors('current_password');

        $this->assertNotNull($admin->fresh());
    }

    public function test_the_app_can_delete_the_account_too(): void
    {
        [$user] = $this->hiker();
        $this->withToken(app(SsoService::class)->issue($user->refresh()));

        $this->deleteJson('/api/v1/me', ['current_password' => 'salah'])->assertStatus(422)->assertJsonStructure(['error']);
        $this->assertNotNull($user->fresh());

        $this->deleteJson('/api/v1/me', ['current_password' => 'rahasia-pendaki'])->assertOk()->assertJson(['ok' => true]);
        $this->assertNull(User::find($user->id));
        $this->getJson('/api/v1/me')->assertStatus(401);
    }
}
