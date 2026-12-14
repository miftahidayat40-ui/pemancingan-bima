<?php

namespace Tests\Feature;

use App\Models\Reservasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_pond_prices_and_facilities(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Pilih kolam')
            ->assertSee('Kolam Harian')
            ->assertSee('Rp30.000')
            ->assertSee('Rp40.000')
            ->assertSee('Kolam Galatama')
            ->assertSee('Rp70.000')
            ->assertSee('Pondok')
            ->assertSee('Kolam Lele')
            ->assertSee(config('pemancingan.jam_buka_lele'))
            ->assertSee(config('pemancingan.jam_buka_galatama'))
            ->assertSee(route('reservasi.store'), false);
    }

    public function test_empty_reservation_payload_shows_required_errors(): void
    {
        $response = $this->post(route('reservasi.store'), []);

        $response->assertRedirect('/')
            ->assertSessionHasErrors([
                'nama' => 'Nama wajib diisi.',
                'whatsapp' => 'Nomor WhatsApp wajib diisi.',
                'kolam' => 'Pilih kolam terlebih dahulu.',
                'tanggal' => 'Tanggal reservasi wajib diisi.',
                'jumlah' => 'Jumlah pemancing wajib diisi.',
            ]);
    }

    public function test_unknown_pond_is_rejected(): void
    {
        $this->travelTo('2026-11-23 09:00:00');

        $response = $this->post(route('reservasi.store'), [
            'nama' => 'Siti',
            'whatsapp' => '081234567890',
            'kolam' => 'Kolam Rahasia',
            'tanggal' => '2026-11-24',
            'jumlah' => 2,
        ]);

        $response->assertSessionHasErrors([
            'kolam' => 'Kolam yang dipilih tidak tersedia.',
        ]);
    }

    public function test_past_reservation_date_is_rejected(): void
    {
        $this->travelTo('2026-11-23 09:00:00');

        $response = $this->post(route('reservasi.store'), [
            'nama' => 'Siti',
            'whatsapp' => '081234567890',
            'kolam' => 'Kolam Harian',
            'tanggal' => '2026-11-22',
            'jumlah' => 2,
        ]);

        $response->assertSessionHasErrors([
            'tanggal' => 'Tanggal reservasi tidak boleh sebelum hari ini.',
        ]);
    }

    public function test_valid_reservation_shows_success_message(): void
    {
        $this->travelTo('2026-11-23 09:00:00');

        $response = $this->post(route('reservasi.store'), [
            'nama' => 'Siti',
            'whatsapp' => '0812-3456-7890',
            'kolam' => 'Kolam Harian',
            'tanggal' => '2026-11-24',
            'jumlah' => 2,
        ]);

        $response->assertRedirect('/')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses', fn (string $pesan): bool => str_contains($pesan, 'Siti')
                && str_contains($pesan, 'Kolam Harian'));

        $this->assertDatabaseHas('reservasis', [
            'nama' => 'Siti',
            'whatsapp' => '0812-3456-7890',
            'kolam' => 'Kolam Harian',
            'tanggal' => '2026-11-24',
            'jumlah' => 2,
            'status' => 'pending',
        ]);
    }

    public function test_accepted_date_blocks_same_pond_but_not_other_pond(): void
    {
        $this->travelTo('2026-11-23 09:00:00');

        Reservasi::factory()->diterima()->create([
            'kolam' => 'Kolam Harian',
            'tanggal' => '2026-11-24',
        ]);

        $payload = [
            'nama' => 'Siti',
            'whatsapp' => '081234567890',
            'tanggal' => '2026-11-24',
            'jumlah' => 2,
        ];

        $this->post(route('reservasi.store'), $payload + ['kolam' => 'Kolam Harian'])
            ->assertSessionHasErrors([
                'tanggal' => 'Tanggal ini sudah dibooking dan diterima untuk kolam yang dipilih. Silakan pilih tanggal lain.',
            ]);

        $this->assertSame(1, Reservasi::query()->count());

        $this->post(route('reservasi.store'), $payload + ['kolam' => 'Kolam Galatama'])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Reservasi::query()->count());
    }

    public function test_pending_date_does_not_block_other_reservation(): void
    {
        $this->travelTo('2026-11-23 09:00:00');

        Reservasi::factory()->create([
            'kolam' => 'Kolam Harian',
            'tanggal' => '2026-11-24',
        ]);

        $this->post(route('reservasi.store'), [
            'nama' => 'Siti',
            'whatsapp' => '081234567890',
            'kolam' => 'Kolam Harian',
            'tanggal' => '2026-11-24',
            'jumlah' => 2,
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Reservasi::query()->count());
    }

    public function test_booked_dates_endpoint_returns_only_accepted_dates_for_selected_pond(): void
    {
        Reservasi::factory()->diterima()->create([
            'kolam' => 'Kolam Harian',
            'tanggal' => '2026-11-24',
        ]);
        Reservasi::factory()->create([
            'kolam' => 'Kolam Harian',
            'tanggal' => '2026-11-25',
        ]);
        Reservasi::factory()->diterima()->create([
            'kolam' => 'Kolam Galatama',
            'tanggal' => '2026-11-26',
        ]);

        $this->getJson(route('reservasi.booked-dates', ['kolam' => 'Kolam Harian']))
            ->assertOk()
            ->assertExactJson(['tanggal' => ['2026-11-24']])
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->getJson(route('reservasi.booked-dates', ['kolam' => 'Kolam Rahasia']))
            ->assertStatus(422);
    }

    public function test_reservation_form_uses_booked_dates_endpoint(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('reservasi.booked-dates'), false)
            ->assertSeeText('Tanggal yang sudah disetujui untuk kolam terpilih tidak tersedia.');
    }
}
