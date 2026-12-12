<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Guards against a tag glued to its first attribute ("<asideclass=", "<formmethod="):
 * the browser then sees an unknown element, so the layout breaks or a form stops working,
 * while the page still answers 200 and text assertions keep passing.
 */
class MarkupSanityTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_view_has_a_tag_glued_to_its_first_attribute(): void
    {
        $bad = [];
        foreach (Finder::create()->files()->in(resource_path('views'))->name('*.blade.php') as $file) {
            if (preg_match_all('/<[a-z][a-z0-9]*(?:class|id|href|src|method|action|type|name|role|style|aria-[a-z]+|data-[a-z-]+)=/', $file->getContents(), $m)) {
                $bad[] = $file->getRelativePathname() . ': ' . implode(', ', array_unique($m[0]));
            }
        }

        $this->assertSame([], $bad);
    }

    public function test_signed_in_timeline_has_its_side_panel_and_working_follow_forms(): void
    {
        $me    = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($me)->get('/linimasa')->assertOk()
            ->assertSee('<aside class="hidden lg:block lg:col-span-4"', false)
            ->assertSee('data-composer', false);

        $this->actingAs($me)->get('/u/' . $other->id)->assertOk()
            ->assertSee('<form method="POST" action="' . route('profiles.follow', $other->id) . '"', false);

        $this->actingAs($me)->post('/u/' . $other->id . '/ikuti')->assertRedirect();
        $this->assertDatabaseHas('follows', ['follower_id' => $me->id, 'followed_id' => $other->id]);
    }
}
