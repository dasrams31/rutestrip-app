<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The AdSense unit (partials.ad): on public reading pages only, once per page. */
class AdsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_ad_unit_is_on_public_pages_once_and_not_on_forms(): void
    {
        foreach (['/', '/routes'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'adsbygoogle.js?client=ca-pub-2702137919168055'), $url);
        }
        $this->assertSame(1, substr_count($this->get('/')->getContent(), 'data-ad-slot="5952549576"'));

        foreach (['/login', '/register', '/sertifikat'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('data-ad-slot', false);
        }
    }
}
