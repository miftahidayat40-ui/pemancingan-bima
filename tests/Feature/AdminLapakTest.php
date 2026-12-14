<?php

namespace Tests\Feature;

use App\LapakStatus;
use App\Models\Lapak;
use App\Models\User;
use Database\Seeders\LapakSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLapakTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_page(): void
    {
        $this->get(route('admin.lapak.index'))
            ->assertRedirect(route('login'));

        $this->post(route('admin.lapak.reset'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_view_lapak_management_page(): void
    {
        $this->seed(LapakSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.lapak.index'))
            ->assertOk()
            ->assertSee('Kelola 40 Lapak')
            ->assertSee('Lapak 1')
            ->assertSee('Lapak 40');
    }

    public function test_admin_can_update_lapak_status(): void
    {
        $this->seed(LapakSeeder::class);

        $lapak = Lapak::query()->where('nomor', 7)->firstOrFail();

        $response = $this->actingAs(User::factory()->create())->patch(
            route('admin.lapak.update', $lapak),
            ['status' => LapakStatus::Terisi->value],
        );

        $response->assertRedirect();
        $this->assertDatabaseHas('lapaks', [
            'id' => $lapak->id,
            'status' => 'terisi',
        ]);
    }

    public function test_admin_can_guncang_name_to_a_random_available_lapak(): void
    {
        $this->seed(LapakSeeder::class);

        $response = $this->actingAs(User::factory()->create())->post(
            route('admin.lapak.guncang'),
            ['nama' => 'Budi', 'mode' => 'acak'],
        );

        $response->assertRedirect();
        $this->assertDatabaseHas('lapaks', [
            'status' => 'terisi',
            'nama_pengisi' => 'Budi',
        ]);
        $this->assertSame(1, Lapak::query()->where('status', LapakStatus::Terisi)->count());
        $this->assertSame(39, Lapak::query()->where('status', LapakStatus::Tersedia)->count());
    }

    public function test_admin_can_guncang_many_names_at_once(): void
    {
        $this->seed(LapakSeeder::class);

        $response = $this->actingAs(User::factory()->create())->post(
            route('admin.lapak.guncang'),
            ['nama' => "Budi\nSiti\nAndi", 'mode' => 'acak'],
        );

        $response->assertRedirect();
        $this->assertSame(3, Lapak::query()->where('status', LapakStatus::Terisi)->count());
        $this->assertSame(37, Lapak::query()->where('status', LapakStatus::Tersedia)->count());
        $this->assertSame(3, Lapak::query()->whereIn('nama_pengisi', ['Budi', 'Siti', 'Andi'])->count());

        foreach (['Budi', 'Siti', 'Andi'] as $nama) {
            $this->assertDatabaseHas('lapaks', [
                'nama_pengisi' => $nama,
                'status' => 'terisi',
            ]);
        }
    }

    public function test_guncang_ignores_empty_lines(): void
    {
        $this->seed(LapakSeeder::class);

        $response = $this->actingAs(User::factory()->create())->post(
            route('admin.lapak.guncang'),
            ['nama' => "  Budi  \n\n   \nSiti", 'mode' => 'acak'],
        );

        $response->assertRedirect();
        $this->assertSame(2, Lapak::query()->where('status', LapakStatus::Terisi)->count());
        $this->assertSame(1, Lapak::query()->where('nama_pengisi', 'Budi')->count());
        $this->assertSame(1, Lapak::query()->where('nama_pengisi', 'Siti')->count());
    }

    public function test_guncang_rejects_more_names_than_available_lapak(): void
    {
        $this->seed(LapakSeeder::class);
        Lapak::query()->where('nomor', '>', 1)->update(['status' => LapakStatus::Terisi->value]);

        $response = $this->actingAs(User::factory()->create())->post(
            route('admin.lapak.guncang'),
            ['nama' => "Budi\nSiti", 'mode' => 'acak'],
        );

        $response->assertSessionHasErrors(['nama' => 'Jumlah nama (2) melebihi lapak tersedia (1).']);
        $this->assertSame(39, Lapak::query()->where('status', LapakStatus::Terisi)->count());
    }

    public function test_guncang_rejects_blank_only_input(): void
    {
        $this->seed(LapakSeeder::class);

        $response = $this->actingAs(User::factory()->create())->post(
            route('admin.lapak.guncang'),
            ['nama' => "  \n \n  ", 'mode' => 'acak'],
        );

        $response->assertSessionHasErrors(['nama' => 'Daftar nama wajib diisi.']);
        $this->assertSame(0, Lapak::query()->where('status', LapakStatus::Terisi)->count());
    }

    public function test_guncang_mode_genap_uses_only_even_lapak(): void
    {
        $this->seed(LapakSeeder::class);

        $this->actingAs(User::factory()->create())->post(
            route('admin.lapak.guncang'),
            ['nama' => "Budi\nSiti\nAndi", 'mode' => 'genap'],
        );

        $terisi = Lapak::query()->where('status', LapakStatus::Terisi)->get();

        $this->assertCount(3, $terisi);
        $this->assertTrue($terisi->every(fn (Lapak $lapak): bool => $lapak->nomor % 2 === 0));
    }

    public function test_guncang_mode_ganjil_uses_only_odd_lapak(): void
    {
        $this->seed(LapakSeeder::class);

        $this->actingAs(User::factory()->create())->post(
            route('admin.lapak.guncang'),
            ['nama' => "Budi\nSiti", 'mode' => 'ganjil'],
        );

        $terisi = Lapak::query()->where('status', LapakStatus::Terisi)->get();

        $this->assertCount(2, $terisi);
        $this->assertTrue($terisi->every(fn (Lapak $lapak): bool => $lapak->nomor % 2 === 1));
    }

    public function test_guncang_mode_genap_falls_back_to_odd_lapak_when_needed(): void
    {
        $this->seed(LapakSeeder::class);
        Lapak::query()
            ->where('nomor', '>', 2)
            ->whereRaw('nomor % 2 = 0')
            ->update(['status' => LapakStatus::Terisi->value]);

        $this->actingAs(User::factory()->create())->post(
            route('admin.lapak.guncang'),
            ['nama' => "Budi\nSiti\nAndi", 'mode' => 'genap'],
        );

        $baru = Lapak::query()->whereIn('nama_pengisi', ['Budi', 'Siti', 'Andi'])->get();

        $this->assertCount(3, $baru);
        $this->assertSame(1, $baru->filter(fn (Lapak $lapak): bool => $lapak->nomor % 2 === 0)->count());
        $this->assertSame(2, $baru->filter(fn (Lapak $lapak): bool => $lapak->nomor % 2 === 1)->count());
    }

    public function test_invalid_guncang_mode_is_rejected(): void
    {
        $this->seed(LapakSeeder::class);

        $response = $this->actingAs(User::factory()->create())->post(
            route('admin.lapak.guncang'),
            ['nama' => 'Budi', 'mode' => 'prima'],
        );

        $response->assertSessionHasErrors(['mode' => 'Mode guncang tidak valid.']);
        $this->assertSame(0, Lapak::query()->where('status', LapakStatus::Terisi)->count());
    }

    public function test_guncang_requires_a_name(): void
    {
        $this->seed(LapakSeeder::class);

        $response = $this->actingAs(User::factory()->create())->post(
            route('admin.lapak.guncang'),
            ['mode' => 'acak'],
        );

        $response->assertSessionHasErrors(['nama' => 'Daftar nama wajib diisi.']);
    }

    public function test_guncang_fails_when_no_lapak_is_available(): void
    {
        $this->seed(LapakSeeder::class);
        Lapak::query()->update(['status' => LapakStatus::Terisi->value]);

        $response = $this->actingAs(User::factory()->create())->post(
            route('admin.lapak.guncang'),
            ['nama' => 'Budi', 'mode' => 'acak'],
        );

        $response->assertSessionHasErrors(['nama' => 'Jumlah nama (1) melebihi lapak tersedia (0).']);
    }

    public function test_admin_can_reset_all_lapak(): void
    {
        $this->seed(LapakSeeder::class);

        $this->actingAs(User::factory()->create())->post(
            route('admin.lapak.guncang'),
            ['nama' => "Budi\nSiti\nAndi", 'mode' => 'acak'],
        );

        $response = $this->post(route('admin.lapak.reset'));

        $response->assertRedirect();
        $this->assertSame(40, Lapak::query()->where('status', LapakStatus::Tersedia)->count());
        $this->assertSame(40, Lapak::query()->whereNull('nama_pengisi')->count());
    }

    public function test_setting_lapak_back_to_tersedia_clears_the_occupant_name(): void
    {
        $this->seed(LapakSeeder::class);

        $lapak = Lapak::query()->where('nomor', 7)->firstOrFail();
        $lapak->update([
            'status' => LapakStatus::Terisi,
            'nama_pengisi' => 'Budi',
        ]);

        $this->actingAs(User::factory()->create())->patch(
            route('admin.lapak.update', $lapak),
            ['status' => LapakStatus::Tersedia->value],
        );

        $this->assertDatabaseHas('lapaks', [
            'id' => $lapak->id,
            'status' => 'tersedia',
            'nama_pengisi' => null,
        ]);
    }

    public function test_invalid_lapak_status_is_rejected(): void
    {
        $this->seed(LapakSeeder::class);

        $lapak = Lapak::query()->where('nomor', 7)->firstOrFail();

        $response = $this->actingAs(User::factory()->create())->patch(
            route('admin.lapak.update', $lapak),
            ['status' => 'unknown'],
        );

        $response->assertSessionHasErrors(['status' => 'Status tidak valid.']);
        $this->assertDatabaseHas('lapaks', [
            'id' => $lapak->id,
            'status' => 'tersedia',
        ]);
    }
}
