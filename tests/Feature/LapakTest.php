<?php

namespace Tests\Feature;

use App\LapakStatus;
use App\Models\Lapak;
use Database\Seeders\LapakSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LapakTest extends TestCase
{
    use RefreshDatabase;

    public function test_guncang_lapak_page_lists_all_40_lapak(): void
    {
        $this->seed(LapakSeeder::class);

        $this->get(route('lapak.index'))
            ->assertOk()
            ->assertSee('Guncang 40 Lapak')
            ->assertSee('Lapak 1')
            ->assertSee('Lapak 40')
            ->assertSeeText('40 total lapak')
            ->assertSeeText('40 tersedia')
            ->assertSeeText('0 terisi');
    }

    public function test_occupant_name_is_shown_on_the_public_lapak_page(): void
    {
        $this->seed(LapakSeeder::class);

        Lapak::query()->where('nomor', 7)->update([
            'status' => LapakStatus::Terisi->value,
            'nama_pengisi' => 'Budi Santoso',
        ]);

        $this->get(route('lapak.index'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Terisi');
    }

    public function test_filled_lapak_updates_the_status_counts(): void
    {
        $this->seed(LapakSeeder::class);

        Lapak::query()->where('nomor', 7)->update(['status' => LapakStatus::Terisi->value]);

        $this->get(route('lapak.index'))
            ->assertOk()
            ->assertSeeText('39 tersedia')
            ->assertSeeText('1 terisi')
            ->assertSee('Terisi');
    }
}
