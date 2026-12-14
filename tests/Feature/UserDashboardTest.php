<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\GpxVersion;
use App\Models\HikingRoute;
use App\Models\LiveShare;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * /user/dashboard: favourites with the plan and GPX links, the hiking record, the
 * Linimasa summary, own trail submissions and live position links that are still open.
 */
class UserDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function user(string $name = 'Sari Pendaki'): User
    {
        return User::factory()->create(['name' => $name, 'role' => 'user']);
    }

    private function makeRoute(string $name, array $extra = []): HikingRoute
    {
        return HikingRoute::create($extra + [
            'name' => $name, 'gpx_file_path' => 'gpx_files/' . \Illuminate\Support\Str::slug($name) . '.gpx', 'distance_km' => 11.1,
            'elevation_gain_m' => 1424, 'naismith_duration_hour' => 5.9,
            'route_coordinates' => [[-7.45, 110.43, 1800], [-7.44, 110.44, 3142]],
        ]);
    }

    private function certificate(User $user, HikingRoute $route, string $status): Certificate
    {
        return Certificate::create([
            'code' => 'RS' . strtoupper(\Illuminate\Support\Str::random(8)), 'user_id' => $user->id, 'hiking_route_id' => $route->id,
            'route_name' => $route->name, 'hiker_name' => $user->name, 'hiked_on' => now()->subDays(3)->toDateString(),
            'photo_path' => 'certificates/puncak.jpg', 'status' => $status,
        ]);
    }

    /** The part of the page inside one dashboard section. */
    private function section(string $html, string $name): string
    {
        $start = strpos($html, 'data-dash="' . $name . '"');
        $this->assertNotFalse($start, "Section {$name} is missing.");

        return substr($html, $start, strpos($html, '</section>', $start) - $start);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('user.dashboard'))->assertRedirect(route('login'));
    }

    public function test_a_new_account_sees_every_section_with_its_empty_state(): void
    {
        $html = $this->actingAs($this->user())->get(route('user.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('Belum ada jalur favorit.', $html);
        $this->assertStringContainsString('Belum ada riwayat pencarian.', $html);

        $hiking = $this->section($html, 'hiking');
        $this->assertStringContainsString('Belum ada sertifikat yang terbit.', $hiking);
        $this->assertStringContainsString('href="' . route('certificates.create') . '"', $hiking);
        $this->assertStringNotContainsString('data-pending-certificates', $hiking);
        $this->assertStringNotContainsString('Gelar pendaki', $hiking);

        $social = $this->section($html, 'linimasa');
        $this->assertStringContainsString('Kamu belum mengirim apa pun ke linimasa.', $social);
        $this->assertStringContainsString('data-unread="0"', $social);
        $this->assertStringNotContainsString('notifikasi baru', $social);

        $submissions = $this->section($html, 'submissions');
        $this->assertStringContainsString('Belum ada kiriman', $submissions);
        $this->assertStringNotContainsString('data-submission=', $submissions);

        $live = $this->section($html, 'live');
        $this->assertStringContainsString('Tidak ada tautan lacak yang aktif.', $live);
        $this->assertStringNotContainsString('data-live-share', $live);
    }

    public function test_favourites_link_to_the_plan_and_the_gpx_download(): void
    {
        $user = $this->user();
        $withFile = $this->makeRoute('Mt. Merbabu via Selo');
        $bare = $this->makeRoute('Mt. Lawu via Cetho');
        $version = GpxVersion::create([
            'hiking_route_id' => $withFile->id, 'version_number' => 1, 'gpx_file_path' => $withFile->gpx_file_path,
            'file_hash' => str_repeat('a', 64), 'verification_status' => 'verified', 'is_active' => true,
        ]);
        $user->favorites()->create(['hiking_route_id' => $withFile->id]);
        $user->favorites()->create(['hiking_route_id' => $bare->id]);

        $this->actingAs($user)->get(route('user.dashboard'))->assertOk()
            ->assertSee('href="' . route('routes.plan', $withFile) . '"', false)
            ->assertSee('href="' . route('routes.plan', $bare) . '"', false)
            ->assertSee('href="' . route('routes.provenance.download-version', [$withFile, $version]) . '"', false)
            // A trail without a stored GPX version offers no download.
            ->assertDontSee('/routes/' . $bare->id . '/provenance/', false);
    }

    public function test_hiking_record_shows_the_title_numbers_and_waiting_certificates(): void
    {
        $user = $this->user();
        $route = $this->makeRoute('Mt. Merbabu via Selo');
        $this->certificate($user, $route, Certificate::APPROVED);
        $this->certificate($user, $this->makeRoute('Mt. Lawu via Cetho'), Certificate::PENDING);
        // Somebody else's certificates never count.
        $this->certificate($this->user('Bayu Lain'), $route, Certificate::PENDING);

        $hiking = $this->section($this->actingAs($user)->get(route('user.dashboard'))->assertOk()->getContent(), 'hiking');

        $this->assertStringContainsString('Gelar pendaki', $hiking);
        $this->assertStringContainsString('Pendakian pertama', $hiking);
        $this->assertStringContainsString('1 sertifikat menunggu ditinjau admin', $hiking);
        $this->assertStringContainsString('href="' . route('profiles.show', $user->id) . '"', $hiking);
        $this->assertStringNotContainsString('Belum ada sertifikat yang terbit.', $hiking);
        // Badges not earned yet stay on the profile page.
        $this->assertStringNotContainsString('Sepuluh gunung', $hiking);
    }

    public function test_linimasa_summary_shows_own_counts_posts_and_new_notifications(): void
    {
        $user = $this->user();
        $other = $this->user('Bayu Merbabu');
        $post = Post::create(['user_id' => $user->id, 'type' => 'status', 'body' => 'Jalur licin setelah pos 3']);
        Post::create(['user_id' => $user->id, 'type' => 'story', 'body' => 'Cerita lama', 'expires_at' => now()->subHour()]);
        Post::create(['user_id' => $other->id, 'type' => 'status', 'body' => 'Kiriman orang lain']);
        DB::table('follows')->insert(['follower_id' => $other->id, 'followed_id' => $user->id, 'created_at' => now()]);

        $social = $this->section($this->actingAs($user)->get(route('user.dashboard'))->assertOk()->getContent(), 'linimasa');

        $this->assertStringContainsString('Jalur licin setelah pos 3', $social);
        $this->assertStringContainsString('href="' . route('posts.show', $post->id) . '"', $social);
        $this->assertStringNotContainsString('Cerita lama', $social);
        $this->assertStringNotContainsString('Kiriman orang lain', $social);
        $this->assertStringContainsString('data-unread="1"', $social);
        $this->assertStringContainsString('1 notifikasi baru', $social);
        $this->assertStringContainsString('href="' . route('account.saved') . '"', $social);
        $this->assertStringNotContainsString('Kamu belum mengirim apa pun ke linimasa.', $social);
    }

    public function test_submissions_show_the_review_status_and_the_admin_note(): void
    {
        $user = $this->user();
        $mine = fn (string $name, string $status) => $this->makeRoute($name, ['uploaded_by' => $user->id, 'source' => 'recording', 'review_status' => $status]);
        $published = $mine('Jalur Tampil', HikingRoute::PUBLISHED);
        $mine('Jalur Menunggu', HikingRoute::PENDING);
        // review_note is written by the admin review only, so it is not mass assignable.
        $mine('Jalur Ditolak', HikingRoute::REJECTED)->forceFill(['review_note' => 'Rekaman terputus di tengah jalur.'])->save();
        $this->makeRoute('Jalur Orang Lain', ['uploaded_by' => $this->user('Bayu Lain')->id, 'review_status' => HikingRoute::PENDING]);

        $submissions = $this->section($this->actingAs($user)->get(route('user.dashboard'))->assertOk()->getContent(), 'submissions');

        foreach ([HikingRoute::PUBLISHED, HikingRoute::PENDING, HikingRoute::REJECTED] as $status) {
            $this->assertStringContainsString('data-submission="' . $status . '"', $submissions);
        }
        $this->assertStringContainsString('Rekaman terputus di tengah jalur.', $submissions);
        $this->assertStringContainsString('href="' . route('routes.show', $published) . '"', $submissions);
        $this->assertStringContainsString('href="' . route('account.submissions') . '"', $submissions);
        $this->assertStringNotContainsString('Jalur Orang Lain', $submissions);
        $this->assertStringNotContainsString('Belum ada kiriman', $submissions);
    }

    public function test_only_the_last_three_submissions_are_listed_with_the_total(): void
    {
        $user = $this->user();
        foreach (range(1, 4) as $i) {
            $this->makeRoute('Kiriman nomor ' . $i, ['uploaded_by' => $user->id, 'review_status' => HikingRoute::PENDING]);
        }

        $submissions = $this->section($this->actingAs($user)->get(route('user.dashboard'))->assertOk()->getContent(), 'submissions');

        $this->assertSame(3, substr_count($submissions, 'data-submission='));
        $this->assertStringNotContainsString('Kiriman nomor 1', $submissions);
        $this->assertStringContainsString('(4)', $submissions);
    }

    public function test_live_links_that_are_still_open_are_listed_and_overdue_ones_are_marked(): void
    {
        $user = $this->user();
        $share = fn (User $owner, array $extra = []) => LiveShare::create($extra + [
            'user_id' => $owner->id, 'token' => LiveShare::newToken(), 'expires_at' => now()->addHours(5),
        ]);
        $active = $share($user, ['label' => 'Merbabu via Selo', 'due_back_at' => now()->addHours(3)]);
        $late = $share($user, ['label' => 'Lawu via Cetho', 'due_back_at' => now()->subHour()]);
        $stopped = $share($user, ['label' => 'Sudah dihentikan']);
        $stopped->end();
        $expired = $share($user, ['label' => 'Sudah habis', 'expires_at' => now()->subMinute()]);
        $foreign = $share($this->user('Bayu Lain'), ['label' => 'Milik orang lain']);

        $live = $this->section($this->actingAs($user)->get(route('user.dashboard'))->assertOk()->getContent(), 'live');

        $this->assertStringContainsString('Merbabu via Selo', $live);
        $this->assertStringContainsString('href="' . $active->url() . '"', $live);
        $this->assertSame(1, substr_count($live, 'data-live-share="active"'));
        $this->assertSame(1, substr_count($live, 'data-live-share="overdue"'));
        $this->assertStringContainsString('Lewat jam kembali', $live);
        $this->assertStringContainsString('href="' . $late->url() . '"', $live);
        foreach ([$stopped, $expired, $foreign] as $hidden) {
            $this->assertStringNotContainsString($hidden->label, $live);
            $this->assertStringNotContainsString($hidden->token, $live);
        }
        $this->assertStringNotContainsString('Tidak ada tautan lacak yang aktif.', $live);
    }

    public function test_the_dashboard_renders_in_english(): void
    {
        $this->actingAs($this->user())->withUnencryptedCookie('rs_lang', 'en')->get(route('user.dashboard'))->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('No certificate issued yet.')
            ->assertSee('No tracking link is active.')
            ->assertDontSee('Tidak ada tautan lacak yang aktif.');
    }

    public function test_the_stats_endpoint_keeps_its_shape(): void
    {
        $this->actingAs($this->user())->getJson(route('user.dashboard.stats'))->assertOk()
            ->assertJsonStructure(['favorites', 'searches', 'comments', 'ratings', 'timestamp']);
    }
}
