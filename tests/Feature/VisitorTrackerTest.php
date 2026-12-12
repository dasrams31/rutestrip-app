<?php

namespace Tests\Feature;

use App\Models\PageVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Page view counting (TrackVisit) and the admin page /admin/pengunjung. */
class VisitorTrackerTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/131.0 Mobile Safari/537.36';

    public function test_a_page_view_is_counted_without_storing_the_address(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER, 'Referer' => 'https://www.facebook.com/groups/1'])
            ->get('/uji-kegunaan?lang=id')->assertOk();

        $visit = PageVisit::sole();
        $this->assertSame('/uji-kegunaan', $visit->path);
        $this->assertSame('facebook.com', $visit->referrer);
        $this->assertSame('ponsel', $visit->device);
        $this->assertFalse($visit->is_member);
        $this->assertSame(64, strlen($visit->visitor));
        $this->assertStringNotContainsString('127.0.0.1', $visit->visitor);
    }

    public function test_same_browser_on_the_same_day_is_one_visitor(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/uji-kegunaan')->assertOk();
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/uji-kegunaan')->assertOk();

        $this->assertSame(2, PageVisit::count());
        $this->assertSame(1, PageVisit::distinct()->count('visitor'));
    }

    public function test_bots_admins_and_missing_pages_are_not_counted(): void
    {
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1)'])->get('/uji-kegunaan')->assertOk();
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('/halaman-yang-tidak-ada')->assertNotFound();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->withHeaders(['User-Agent' => self::BROWSER])->get('/uji-kegunaan')->assertOk();
        $this->actingAs($admin)->withHeaders(['User-Agent' => self::BROWSER])->get('/admin/pengunjung')->assertOk();

        $this->assertSame(0, PageVisit::count());
    }

    public function test_admin_page_shows_the_numbers_and_is_closed_to_others(): void
    {
        $this->get('/admin/pengunjung')->assertRedirect();
        $this->actingAs(User::factory()->create(['role' => 'user']))->get('/admin/pengunjung')->assertForbidden();

        $today = now()->toDateString();
        foreach (['a', 'a', 'b'] as $who) {
            PageVisit::create(['day' => $today, 'visitor' => str_repeat($who, 64), 'path' => '/search', 'referrer' => 'facebook.com', 'device' => 'ponsel']);
        }
        PageVisit::create(['day' => now()->subDays(40)->toDateString(), 'visitor' => str_repeat('c', 64), 'path' => '/lama', 'device' => 'komputer']);

        $page = $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin/pengunjung')->assertOk();

        $series = collect($page->viewData('series'))->keyBy('key');
        $this->assertSame(2, $series['visitors']['today']);
        $this->assertSame(3, $series['views']['total']);
        $page->assertSee('/search')->assertSee('facebook.com')->assertDontSee('/lama');
    }
}
