<?php

namespace Tests\Feature;

use App\Models\LiveShare;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Linimasa search and notifications, profile photos, the live position entry page
 * and "Masuk dengan Google".
 */
class SocialWebExtrasTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $name, string $role = 'user'): User
    {
        return User::factory()->create(['name' => $name, 'role' => $role]);
    }

    public function test_search_finds_hikers_by_name_and_offers_to_follow(): void
    {
        $me = $this->user('Sari Pendaki');
        $this->user('Bayu Merbabu');
        $this->user('Citra Lawu');

        $this->get(route('linimasa.search'))->assertRedirect(route('login'));

        $this->actingAs($me)->get(route('linimasa.search', ['q' => 'bayu']))
            ->assertOk()
            ->assertSee('Bayu Merbabu')
            ->assertDontSee('Citra Lawu')
            ->assertSee('noindex', false);

        $this->actingAs($me)->get(route('linimasa.search', ['q' => 'zzzz']))
            ->assertOk()->assertSee('Tidak ada pendaki dengan nama itu.');
    }

    public function test_search_does_not_treat_wildcards_as_wildcards(): void
    {
        $me = $this->user('Sari');
        $this->user('Bayu Merbabu');

        $this->actingAs($me)->get(route('linimasa.search', ['q' => '%%']))
            ->assertOk()->assertDontSee('Bayu Merbabu');
    }

    public function test_suggestions_list_followed_hikers_once_and_skip_the_ones_already_followed(): void
    {
        $me    = $this->user('Sari');
        $known = $this->user('Bayu Dikenal');
        $new   = $this->user('Citra Baru');
        $quiet = $this->user('Dodi Sepi');
        DB::table('follows')->insert([
            ['follower_id' => $me->id, 'followed_id' => $known->id, 'created_at' => now()],
            ['follower_id' => $known->id, 'followed_id' => $new->id, 'created_at' => now()],
        ]);

        $this->actingAs($me)->get(route('linimasa.search'))
            ->assertOk()
            ->assertSee('Citra Baru')
            ->assertDontSee('Bayu Dikenal')
            ->assertDontSee('Dodi Sepi');
    }

    public function test_notifications_show_new_followers_and_are_marked_read_when_opened(): void
    {
        $me    = $this->user('Sari');
        $other = $this->user('Bayu Merbabu');

        $this->actingAs($other)->post(route('profiles.follow', $me->id));

        $this->actingAs($me)->get(route('linimasa'))->assertOk()->assertSee('1 notifikasi baru');
        $this->actingAs($me)->get(route('linimasa.notifications'))
            ->assertOk()
            ->assertSee('Bayu Merbabu')
            ->assertSee('mulai mengikutimu')
            ->assertSee('Baru');

        $this->assertNotNull($me->fresh()->notifications_read_at);
        $this->travel(2)->seconds();
        $this->actingAs($me->fresh())->get(route('linimasa'))->assertOk()->assertDontSee('notifikasi baru');
    }

    public function test_a_hiker_uploads_and_removes_a_profile_photo(): void
    {
        Storage::fake('public');
        $me = $this->user('Sari');

        $this->actingAs($me)->post(route('settings.update'), [
            'section' => 'avatar',
            'avatar'  => UploadedFile::fake()->image('saya.png', 900, 600),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $path = $me->fresh()->avatar_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([400, 400], [$w, $h]);

        $this->get(route('profiles.show', $me->id))->assertOk()->assertSee($me->fresh()->avatarUrl(), false);

        $this->actingAs($me->fresh())->post(route('settings.update'), ['section' => 'avatar', 'remove' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertNull($me->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_a_file_that_is_not_a_picture_is_refused_as_profile_photo(): void
    {
        Storage::fake('public');
        $me = $this->user('Sari');

        $this->actingAs($me)->post(route('settings.update'), [
            'section' => 'avatar',
            'avatar'  => UploadedFile::fake()->create('catatan.pdf', 20, 'application/pdf'),
        ])->assertSessionHasErrors('avatar');

        $this->assertNull($me->fresh()->avatar_path);
    }

    public function test_api_avatar_suggestions_and_notifications(): void
    {
        Storage::fake('public');
        config(['services.sso.secret' => 'test-sso-secret']);
        $me    = $this->user('Sari');
        $other = $this->user('Bayu Merbabu');
        DB::table('follows')->insert(['follower_id' => $other->id, 'followed_id' => $me->id, 'created_at' => now()]);

        $this->postJson('/api/v1/me/avatar')->assertStatus(401);
        $this->withToken(app(\App\Services\SsoService::class)->issue($me->refresh()));

        $this->postJson('/api/v1/me/avatar')->assertStatus(422)->assertJsonValidationErrors('avatar');
        $url = $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('saya.jpg', 500, 800)], ['Accept' => 'application/json'])
            ->assertOk()->json('avatar_url');
        $this->assertSame($me->fresh()->avatarUrl(), $url);
        $this->getJson('/api/v1/users/' . $me->id)->assertOk()->assertJsonPath('avatar_url', $url);

        $this->getJson('/api/v1/users/suggestions')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Bayu Merbabu');

        $this->getJson('/api/v1/me/notifications?peek=1')->assertOk()->assertJsonPath('unread', 1);
        $this->getJson('/api/v1/me/notifications')->assertOk()
            ->assertJsonPath('data.0.type', 'follow')
            ->assertJsonPath('data.0.actor.name', 'Bayu Merbabu')
            ->assertJsonPath('data.0.unread', true);
        $this->travel(2)->seconds();
        $this->getJson('/api/v1/me/notifications?peek=1')->assertOk()->assertJsonPath('unread', 0);

        $this->deleteJson('/api/v1/me/avatar')->assertOk()->assertJsonPath('avatar_url', null);
        $this->assertNull($me->fresh()->avatar_path);
    }

    public function test_live_entry_page_sends_a_pasted_link_to_its_map(): void
    {
        $owner = $this->user('Sari');
        $share = LiveShare::create([
            'user_id' => $owner->id, 'token' => LiveShare::newToken(), 'expires_at' => now()->addHours(2),
        ]);

        $this->get(route('live.enter'))->assertOk()->assertSee('Lacak lokasi pendaki');
        $this->get(route('live.enter', ['kode' => $share->token]))->assertRedirect(route('live.show', $share->token));
        $this->get(route('live.enter', ['kode' => ' ' . route('live.show', $share->token) . ' ']))
            ->assertRedirect(route('live.show', $share->token));
        $this->get(route('live.enter', ['kode' => 'bukan tautan']))
            ->assertOk()->assertSee('Itu bukan tautan lacak RuteStrip.');
    }

    public function test_google_sign_in_is_off_without_keys(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get(route('login'))->assertOk()->assertDontSee('Masuk dengan Google');
        $this->get(route('auth.google'))->assertNotFound();
        $this->get(route('auth.google.callback', ['code' => 'x', 'state' => 'y']))->assertNotFound();
    }

    private function fakeGoogle(array $info): void
    {
        config(['services.google.client_id' => 'id-uji', 'services.google.client_secret' => 'rahasia-uji']);
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'token-uji']),
            'openidconnect.googleapis.com/*' => Http::response($info),
        ]);
    }

    public function test_google_sign_in_makes_an_account_and_reuses_it(): void
    {
        $this->fakeGoogle(['sub' => 'g-123', 'email' => 'Sari@Example.com', 'email_verified' => true, 'name' => 'Sari Pendaki']);

        $this->get(route('login'))->assertOk()->assertSee('Masuk dengan Google');
        $location = $this->get(route('auth.google'))->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame(route('auth.google.callback'), $query['redirect_uri']);

        $this->get(route('auth.google.callback', ['code' => 'kode', 'state' => $query['state']]))
            ->assertRedirect(route('user.dashboard'));

        $user = User::where('email', 'sari@example.com')->firstOrFail();
        $this->assertSame('g-123', $user->google_id);
        $this->assertSame('user', $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);

        // Second time: the same account, no duplicate.
        auth()->logout();
        $state = [];
        parse_str((string) parse_url($this->get(route('auth.google'))->headers->get('Location'), PHP_URL_QUERY), $state);
        $this->get(route('auth.google.callback', ['code' => 'kode', 'state' => $state['state']]))->assertRedirect();
        $this->assertSame(1, User::where('email', 'sari@example.com')->count());
    }

    public function test_google_sign_in_links_an_existing_account_by_verified_email(): void
    {
        $existing = User::factory()->create(['email' => 'bayu@example.com', 'role' => 'user']);
        $this->fakeGoogle(['sub' => 'g-777', 'email' => 'bayu@example.com', 'email_verified' => true, 'name' => 'Bayu']);

        parse_str((string) parse_url($this->get(route('auth.google'))->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->get(route('auth.google.callback', ['code' => 'kode', 'state' => $query['state']]))->assertRedirect();

        $this->assertSame('g-777', $existing->fresh()->google_id);
        $this->assertAuthenticatedAs($existing);
    }

    public function test_google_sign_in_refuses_a_wrong_state_and_an_unverified_email(): void
    {
        $this->fakeGoogle(['sub' => 'g-1', 'email' => 'baru@example.com', 'email_verified' => false, 'name' => 'Baru']);

        $this->get(route('auth.google'));
        $this->get(route('auth.google.callback', ['code' => 'kode', 'state' => 'salah']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        parse_str((string) parse_url($this->get(route('auth.google'))->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->get(route('auth.google.callback', ['code' => 'kode', 'state' => $query['state']]))
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertSame(0, User::where('email', 'baru@example.com')->count());
    }

    public function test_google_sign_in_sends_admins_to_the_password_form(): void
    {
        User::factory()->create(['email' => 'admin@example.com', 'role' => 'admin']);
        $this->fakeGoogle(['sub' => 'g-2', 'email' => 'admin@example.com', 'email_verified' => true, 'name' => 'Admin']);
        parse_str((string) parse_url($this->get(route('auth.google'))->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->get(route('auth.google.callback', ['code' => 'kode', 'state' => $query['state']]))
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_the_app_gets_a_one_time_code_and_swaps_it_with_its_verifier(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);
        $this->getJson('/api/v1/auth/google')->assertOk()->assertExactJson(['enabled' => false]);
        $this->postJson('/api/v1/auth/google', ['code' => 'x', 'verifier' => 'y'])->assertNotFound();

        $this->fakeGoogle(['sub' => 'g-app', 'email' => 'app@example.com', 'email_verified' => true, 'name' => 'Pendaki App']);
        $this->getJson('/api/v1/auth/google')->assertOk()->assertExactJson(['enabled' => true]);

        $verifier  = str_repeat('v', 64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        // Somebody else is signed in on the phone's browser: the app flow still runs, and leaves that session alone.
        $other = User::factory()->create();
        $this->actingAs($other);
        parse_str((string) parse_url($this->get(route('auth.google', ['app' => $challenge]))->assertRedirect()->headers->get('Location'), PHP_URL_QUERY), $query);
        $page = $this->get(route('auth.google.callback', ['code' => 'kode', 'state' => $query['state']]))
            ->assertOk()->assertSee('Buka aplikasi RuteStrip');
        $this->assertAuthenticatedAs($other);

        $this->assertSame(1, preg_match('~rutestrip://auth/google\?code=([A-Za-z0-9]{48})~', $page->getContent(), $m));
        $user = User::where('email', 'app@example.com')->firstOrFail();

        // The wrong verifier burns the code; so a second try with the right one fails too.
        $this->postJson('/api/v1/auth/google', ['code' => $m[1], 'verifier' => 'bukan-ini'])->assertStatus(422);
        $this->postJson('/api/v1/auth/google', ['code' => $m[1], 'verifier' => $verifier])->assertStatus(422);

        parse_str((string) parse_url($this->get(route('auth.google', ['app' => $challenge]))->headers->get('Location'), PHP_URL_QUERY), $query);
        $page = $this->get(route('auth.google.callback', ['code' => 'kode', 'state' => $query['state']]))->assertOk();
        preg_match('~rutestrip://auth/google\?code=([A-Za-z0-9]{48})~', $page->getContent(), $m);

        $token = $this->postJson('/api/v1/auth/google', ['code' => $m[1], 'verifier' => $verifier])
            ->assertOk()->assertJsonPath('user.email', 'app@example.com')->json('token');
        $this->assertSame((string) $user->id, (string) app(\App\Services\SsoService::class)->decode($token)['sub']);
        $this->postJson('/api/v1/auth/google', ['code' => $m[1], 'verifier' => $verifier])->assertStatus(422);

        // A signed-in visitor on the website (no ?app=) is sent to the dashboard.
        $this->get(route('auth.google'))->assertRedirect(route('user.dashboard'));
    }
}
