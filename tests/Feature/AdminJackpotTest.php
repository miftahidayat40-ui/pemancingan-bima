<?php

namespace Tests\Feature;

use App\Models\Jackpot;
use App\Models\User;
use Database\Seeders\JackpotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminJackpotTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_page(): void
    {
        $this->get(route('admin.jackpot.index'))
            ->assertRedirect(route('login'));

        $this->put(route('admin.jackpot.update'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_view_jackpot_management_page(): void
    {
        $this->seed(JackpotSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.jackpot.index'))
            ->assertOk()
            ->assertSeeText('Jackpot Kolam')
            ->assertSeeText('Kolam Lele')
            ->assertSeeText('Kolam Galatama')
            ->assertSeeText('Simpan Jackpot');
    }

    public function test_admin_can_update_jackpot_nominal(): void
    {
        $this->actingAs(User::factory()->create())->put(
            route('admin.jackpot.update'),
            ['nominal' => ['lele' => 750000, 'galatama' => 2500000]],
        )->assertRedirect();

        $this->assertDatabaseHas('jackpots', [
            'kolam' => 'lele',
            'nominal' => 750000,
        ]);
        $this->assertDatabaseHas('jackpots', [
            'kolam' => 'galatama',
            'nominal' => 2500000,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Rp750.000')
            ->assertSeeText('Rp2.500.000');

        $this->get(route('galatama.index'))
            ->assertOk()
            ->assertSeeText('Rp2.500.000');
    }

    public function test_update_requires_nominal_for_each_kolam(): void
    {
        $this->seed(JackpotSeeder::class);

        $this->actingAs(User::factory()->create())->put(
            route('admin.jackpot.update'),
            [],
        )->assertSessionHasErrors([
            'nominal.lele' => 'Nominal jackpot Kolam Lele wajib diisi.',
            'nominal.galatama' => 'Nominal jackpot Kolam Galatama wajib diisi.',
        ]);

        $this->assertSame(500000.0, Jackpot::query()->where('kolam', 'lele')->firstOrFail()->nominal);
        $this->assertSame(1000000.0, Jackpot::query()->where('kolam', 'galatama')->firstOrFail()->nominal);
    }

    public function test_update_rejects_negative_nominal(): void
    {
        $this->actingAs(User::factory()->create())->put(
            route('admin.jackpot.update'),
            ['nominal' => ['lele' => -1, 'galatama' => 1000]],
        )->assertSessionHasErrors(['nominal.lele' => 'Nominal jackpot Kolam Lele tidak boleh negatif.']);

        $this->assertSame(0, Jackpot::query()->count());
    }

    public function test_update_ignores_unknown_kolam(): void
    {
        $this->actingAs(User::factory()->create())->put(
            route('admin.jackpot.update'),
            ['nominal' => ['lele' => 1000, 'galatama' => 2000, 'patin' => 3000]],
        )->assertRedirect();

        $this->assertSame(2, Jackpot::query()->count());
    }
}
