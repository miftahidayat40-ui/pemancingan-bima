<?php

namespace Tests\Feature;

use Database\Seeders\JackpotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JackpotTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_jackpot_for_each_kolam(): void
    {
        $this->seed(JackpotSeeder::class);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Jackpot kolam')
            ->assertSeeText('Rp500.000')
            ->assertSeeText('Rp1.000.000');
    }

    public function test_galatama_page_shows_galatama_jackpot(): void
    {
        $this->seed(JackpotSeeder::class);

        $this->get(route('galatama.index'))
            ->assertOk()
            ->assertSeeText('Jackpot Kolam Galatama')
            ->assertSeeText('Rp1.000.000');
    }

    public function test_live_endpoint_includes_galatama_jackpot(): void
    {
        $this->seed(JackpotSeeder::class);

        $this->get(route('galatama.live'))
            ->assertOk()
            ->assertSeeText('Jackpot Kolam Galatama')
            ->assertSeeText('Rp1.000.000');
    }
}
