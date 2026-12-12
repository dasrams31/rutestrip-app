<?php

namespace Tests\Feature;

use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Blog of RuteStrip Portal: admin writing, the public pages, likes, comments and the sitemap. */
class BlogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function article(array $attributes = []): BlogPost
    {
        return BlogPost::create($attributes + [
            'title' => 'Panduan Merbabu via Selo', 'slug' => 'panduan-merbabu-via-selo', 'status' => BlogPost::PUBLISHED, 'published_at' => now()->subDay(),
            'body' => "## Sebelum berangkat\n\nBawa air dari **basecamp**. <script>alert(1)</script>\n\n[Lihat jalurnya](https://rutestrip.ai.id/routes)",
            'tags' => 'Merbabu, panduan',
        ]);
    }

    public function test_only_admins_reach_the_blog_panel(): void
    {
        $this->get('/admin/blog')->assertRedirect();
        $this->actingAs(User::factory()->create())->get('/admin/blog')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin/blog')->assertOk()->assertSee('Blog portal.');
        $this->actingAs($this->admin())->get('/admin/blog/tulis')->assertOk()->assertSee('Isi tulisan');
    }

    public function test_an_admin_writes_a_draft_then_publishes_it(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/blog', ['title' => 'Jalur Lawu untuk pemula', 'body' => 'pendek', 'status' => 'draft'])->assertSessionHasErrors('body');

        $this->actingAs($admin)->post('/admin/blog', [
            'title' => 'Jalur Lawu untuk pemula', 'body' => 'Tiga jalur Lawu dibandingkan dari jarak dan tanjakannya.', 'status' => 'draft', 'tags' => 'Lawu, pemula, Lawu',
            'cover' => UploadedFile::fake()->image('lawu.jpg', 1200, 675),
        ])->assertRedirect();

        $post = BlogPost::firstOrFail();
        $this->assertSame('jalur-lawu-untuk-pemula', $post->slug);
        $this->assertSame('Lawu, pemula', $post->tags);
        $this->assertNull($post->published_at);
        Storage::disk('public')->assertExists($post->cover_path);

        // A draft is not public, but its writer can preview it.
        auth()->logout();
        $this->get('/blog/jalur-lawu-untuk-pemula')->assertNotFound();
        $this->get('/blog')->assertOk()->assertDontSee('Jalur Lawu untuk pemula');
        $this->actingAs($admin)->get('/blog/jalur-lawu-untuk-pemula')->assertOk()->assertSee('noindex, nofollow', false);

        $this->actingAs($admin)->put("/admin/blog/{$post->id}", ['title' => 'Jalur Lawu untuk pemula', 'body' => $post->body, 'status' => 'published'])->assertRedirect();
        $this->assertTrue($post->fresh()->isPublic());
        $this->assertSame('jalur-lawu-untuk-pemula', $post->fresh()->slug);

        auth()->logout();
        $this->get('/blog')->assertOk()->assertSee('Jalur Lawu untuk pemula');

        $this->actingAs($admin)->delete("/admin/blog/{$post->id}")->assertRedirect(route('admin.blog'));
        $this->assertSame(0, BlogPost::count());
        Storage::disk('public')->assertMissing($post->cover_path);
    }

    public function test_the_edit_form_opens_and_an_image_is_uploaded_for_the_body(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $post  = $this->article();

        $this->actingAs($admin)->get("/admin/blog/{$post->id}")->assertOk()
            ->assertSee('Panduan Merbabu via Selo')->assertSee('Lihat di portal');

        $this->actingAs(User::factory()->create())->post(route('admin.blog.image'), ['image' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
        $json = $this->actingAs($admin)->postJson(route('admin.blog.image'), ['image' => UploadedFile::fake()->image('puncak.jpg', 800, 600)])
            ->assertOk()->assertJsonStructure(['url', 'markdown'])->json();
        $this->assertStringContainsString($json['url'], $json['markdown']);
        $this->actingAs($admin)->postJson(route('admin.blog.image'), [])->assertStatus(422);
    }

    public function test_an_article_page_is_indexable_and_safe(): void
    {
        $post = $this->article();
        $views = $post->views;

        $page = $this->get('/blog/panduan-merbabu-via-selo')->assertOk()
            ->assertSee('Panduan Merbabu via Selo')
            ->assertSee('<h2>Sebelum berangkat</h2>', false)
            ->assertSee('<strong>basecamp</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertSee('index, follow', false)
            ->assertSee('<link rel="canonical" href="' . route('blog.show', $post) . '">', false)
            ->assertSee('property="og:type" content="article"', false)
            ->assertSee('Masuk untuk ikut berkomentar.');
        $this->assertSame($views + 1, $post->fresh()->views);

        $this->get('/blog?tag=merbabu')->assertOk()->assertSee('Panduan Merbabu via Selo')->assertSee('noindex, follow', false);
        $this->get('/blog?tag=mer')->assertOk()->assertDontSee('Panduan Merbabu via Selo');
        $this->get('/blog/feed.xml')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')->assertSee(route('blog.show', $post), false);

        Cache::flush();
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('blog.show', $post), false)->assertSee(route('blog.index'), false);
    }

    public function test_a_scheduled_article_waits_for_its_time(): void
    {
        $this->article(['published_at' => now()->addDay()]);

        $this->get('/blog/panduan-merbabu-via-selo')->assertNotFound();
        $this->travel(2)->days();
        $this->get('/blog/panduan-merbabu-via-selo')->assertOk();
    }

    public function test_likes_work_without_login_and_stay_one_per_visitor(): void
    {
        $post = $this->article();
        $url = '/blog/panduan-merbabu-via-selo/suka';

        $first = $this->postJson($url)->assertOk()->assertJson(['liked' => true, 'count' => 1]);
        $visitor = $first->getCookie('rs_vid')?->getValue();
        $this->assertNotNull($visitor);

        // The same visitor: still one like, then none.
        $this->withCredentials()->withCookie('rs_vid', $visitor)->postJson($url, ['liked' => 1])->assertJson(['liked' => true, 'count' => 1]);
        $this->withCredentials()->withCookie('rs_vid', $visitor)->postJson($url)->assertJson(['liked' => false, 'count' => 0]);

        $user = User::factory()->create();
        $this->actingAs($user)->postJson($url)->assertJson(['liked' => true, 'count' => 1]);
        $this->actingAs($user)->postJson($url, ['liked' => 1])->assertJson(['count' => 1]);
        $this->assertSame(1, $post->likes()->count());
    }

    public function test_comments_need_an_account_and_only_the_writer_or_an_admin_deletes(): void
    {
        $post = $this->article();
        $url = '/blog/panduan-merbabu-via-selo/komentar';

        $this->post($url, ['body' => 'Terima kasih panduannya.'])->assertRedirect(route('login'));

        $sari = User::factory()->create(['name' => 'Sari']);
        $this->actingAs($sari)->post($url, ['body' => ''])->assertSessionHasErrors('body');
        $this->actingAs($sari)->post($url, ['body' => 'Sumber air di pos 2 masih ada <b>minggu lalu</b>.'])->assertRedirect();
        $comment = BlogComment::firstOrFail();

        $this->get('/blog/panduan-merbabu-via-selo')->assertOk()->assertSee('Sari')->assertSee('&lt;b&gt;minggu lalu&lt;/b&gt;', false);

        $this->actingAs(User::factory()->create())->delete("$url/{$comment->id}")->assertForbidden();
        $this->actingAs($sari)->delete("$url/{$comment->id}")->assertRedirect();
        $this->assertSame(0, BlogComment::count());

        $this->actingAs($sari)->post($url, ['body' => 'Komentar kedua dari Sari.']);
        $this->actingAs($this->admin())->delete('/admin/blog/komentar/' . BlogComment::firstOrFail()->id)->assertRedirect();
        $this->assertSame(0, BlogComment::count());
    }

    public function test_on_the_portal_domain_the_blog_lives_there(): void
    {
        config(['services.hub.host' => 'hub.test', 'app.url' => 'http://localhost']);
        $this->app['router']->setRoutes(new \Illuminate\Routing\RouteCollection());
        \Illuminate\Support\Facades\Route::middleware('web')->group(base_path('routes/web.php'));
        $this->app['router']->getRoutes()->refreshNameLookups();
        Cache::flush();
        $this->article();

        $this->get('http://hub.test/blog')->assertOk()->assertSee('Panduan Merbabu via Selo');
        $this->get('http://hub.test/blog/panduan-merbabu-via-selo')->assertOk()->assertSee('<link rel="canonical" href="http://hub.test/blog/panduan-merbabu-via-selo">', false);
        $this->get('http://hub.test/login')->assertOk();
        $this->get('http://hub.test/sitemap.xml')->assertOk()->assertSee('<loc>http://hub.test/blog/panduan-merbabu-via-selo</loc>', false);
        $this->get('http://hub.test/')->assertOk()->assertSee('Dari blog RuteStrip')->assertSee('Panduan Merbabu via Selo')->assertSee('Daftar gunung dan jalur pendakian');

        $this->get('http://localhost/blog')->assertRedirect('https://hub.test/blog');
        $this->get('http://localhost/blog/panduan-merbabu-via-selo')->assertRedirect('https://hub.test/blog/panduan-merbabu-via-selo');
    }
}
