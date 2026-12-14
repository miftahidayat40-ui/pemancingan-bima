<?php

namespace Tests\Feature;

use App\GalatamaSesi;
use App\Models\GalatamaTangkapan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalatamaTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_reminds_visitors_about_kiki_riri_bait(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Pengingat khusus galatama')
            ->assertSeeText('Umpan wajib: Kiki Riri');
    }

    public function test_live_page_shows_empty_state_for_each_session(): void
    {
        $this->get(route('galatama.index'))
            ->assertOk()
            ->assertSeeText('Juara Terberat 1 & 2')
            ->assertSeeText('Belum ada tangkapan')
            ->assertSeeText('Sesi 1')
            ->assertSeeText('Sesi 2')
            ->assertSeeText('Berat pertama sesi ini')
            ->assertSeeText('Umpan wajib galatama')
            ->assertSeeText('Kiki Riri');
    }

    public function test_live_page_ranks_overall_and_per_session_winners(): void
    {
        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Satu,
            'nama_peserta' => 'Budi',
            'berat' => 10.50,
        ]);
        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Satu,
            'nama_peserta' => 'Siti',
            'berat' => 12.25,
        ]);
        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Satu,
            'nama_peserta' => 'Andi',
            'berat' => 9.00,
        ]);
        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Dua,
            'nama_peserta' => 'Rudi',
            'berat' => 15.75,
        ]);
        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Dua,
            'nama_peserta' => 'Dewi',
            'berat' => 11.00,
        ]);

        $this->get(route('galatama.index'))
            ->assertOk()
            ->assertSeeTextInOrder(['Rudi', '15,75 kg', 'Siti', '12,25 kg'])
            ->assertSeeText('10,50 kg')
            ->assertSeeText('Budi')
            ->assertSeeText('Kiki Riri')
            ->assertDontSeeText('Andi')
            ->assertDontSeeText('Dewi');
    }

    public function test_live_endpoint_returns_updated_scoreboard_without_cache(): void
    {
        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Dua,
            'nama_peserta' => 'Budi',
            'berat' => 7.25,
        ]);

        $this->get(route('galatama.live'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSeeText('Budi')
            ->assertSeeText('7,25 kg')
            ->assertSeeText('Kiki Riri');
    }
}
