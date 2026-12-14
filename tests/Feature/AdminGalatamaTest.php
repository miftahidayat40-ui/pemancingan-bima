<?php

namespace Tests\Feature;

use App\GalatamaSesi;
use App\Models\GalatamaTangkapan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGalatamaTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_page(): void
    {
        $tangkapan = GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Satu,
            'nama_peserta' => 'Budi',
            'berat' => 5.00,
        ]);

        $this->get(route('admin.galatama.index'))
            ->assertRedirect(route('login'));
        $this->post(route('admin.galatama.store'))
            ->assertRedirect(route('login'));
        $this->post(route('admin.galatama.reset'))
            ->assertRedirect(route('login'));
        $this->delete(route('admin.galatama.destroy', $tangkapan))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_view_galatama_management_page(): void
    {
        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Dua,
            'nama_peserta' => 'Budi',
            'berat' => 12.34,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.galatama.index'))
            ->assertOk()
            ->assertSee('Live Galatama')
            ->assertSee('Budi')
            ->assertSee('12,34 kg')
            ->assertSeeText('umpan wajib')
            ->assertSee('Kiki Riri');
    }

    public function test_admin_can_record_a_catch(): void
    {
        $this->actingAs(User::factory()->create())->post(
            route('admin.galatama.store'),
            ['sesi' => 2, 'nama_peserta' => 'Siti', 'berat' => 12.34, 'umpan' => 'kiki riri'],
        )->assertRedirect();

        $this->assertDatabaseHas('galatama_tangkapans', [
            'sesi' => 2,
            'nama_peserta' => 'Siti',
            'berat' => 12.34,
            'umpan' => 'kiki riri',
        ]);
    }

    public function test_store_requires_session_name_and_weight(): void
    {
        $this->actingAs(User::factory()->create())->post(
            route('admin.galatama.store'),
            [],
        )->assertSessionHasErrors([
            'sesi' => 'Sesi wajib dipilih.',
            'nama_peserta' => 'Nama peserta wajib diisi.',
            'berat' => 'Berat ikan wajib diisi.',
            'umpan' => 'Umpan wajib diisi.',
        ]);

        $this->assertSame(0, GalatamaTangkapan::query()->count());
    }

    public function test_store_rejects_unknown_session(): void
    {
        $this->actingAs(User::factory()->create())->post(
            route('admin.galatama.store'),
            ['sesi' => 3, 'nama_peserta' => 'Budi', 'berat' => 5, 'umpan' => 'kiki riri'],
        )->assertSessionHasErrors(['sesi' => 'Sesi tidak valid.']);

        $this->assertSame(0, GalatamaTangkapan::query()->count());
    }

    public function test_store_rejects_bait_other_than_kiki_riri(): void
    {
        $this->actingAs(User::factory()->create())->post(
            route('admin.galatama.store'),
            ['sesi' => 1, 'nama_peserta' => 'Budi', 'berat' => 5, 'umpan' => 'umpan lain'],
        )->assertSessionHasErrors(['umpan' => 'Umpan galatama wajib menggunakan Kiki Riri.']);

        $this->assertSame(0, GalatamaTangkapan::query()->count());
    }

    public function test_store_rejects_zero_weight(): void
    {
        $this->actingAs(User::factory()->create())->post(
            route('admin.galatama.store'),
            ['sesi' => 1, 'nama_peserta' => 'Budi', 'berat' => 0, 'umpan' => 'kiki riri'],
        )->assertSessionHasErrors(['berat' => 'Berat minimal 0,01 kg.']);

        $this->assertSame(0, GalatamaTangkapan::query()->count());
    }

    public function test_admin_can_delete_a_catch(): void
    {
        $tangkapan = GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Satu,
            'nama_peserta' => 'Budi',
            'berat' => 5.00,
        ]);

        $this->actingAs(User::factory()->create())
            ->delete(route('admin.galatama.destroy', $tangkapan))
            ->assertRedirect();

        $this->assertDatabaseMissing('galatama_tangkapans', ['id' => $tangkapan->id]);
    }

    public function test_admin_can_reset_all_catches(): void
    {
        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Satu,
            'nama_peserta' => 'Budi',
            'berat' => 5.00,
        ]);
        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Dua,
            'nama_peserta' => 'Siti',
            'berat' => 6.00,
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('admin.galatama.reset'))
            ->assertRedirect();

        $this->assertSame(0, GalatamaTangkapan::query()->count());
    }
}
