<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_google_maps_link(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Buka di Google Maps')
            ->assertSee(config('pemancingan.maps_url'), false);
    }

    public function test_footer_shows_google_maps_link_on_public_pages(): void
    {
        $this->get(route('galatama.index'))
            ->assertOk()
            ->assertSeeText('Google Maps')
            ->assertSee(config('pemancingan.maps_url'), false);
    }
}
