<?php

namespace Tests\Feature;

use App\Models\Reservasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminReservasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_page(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_login_page_renders(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk Admin');
    }

    public function test_valid_credentials_log_admin_in(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@bima.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->post(route('login'), [
            'email' => 'admin@bima.test',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_invalid_credentials_show_error(): void
    {
        User::factory()->create(['email' => 'admin@bima.test']);

        $response = $this->post(route('login'), [
            'email' => 'admin@bima.test',
            'password' => 'salah',
        ]);

        $response->assertSessionHasErrors(['email' => 'Email atau password salah.']);
        $this->assertGuest();
    }

    public function test_authenticated_admin_can_log_out(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_dashboard_lists_reservations(): void
    {
        $admin = User::factory()->create();
        Reservasi::factory()->create(['nama' => 'Andi', 'kolam' => 'Kolam Harian']);
        Reservasi::factory()->diterima()->create(['nama' => 'Budi', 'kolam' => 'Kolam Galatama']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Reservasi')
            ->assertSee('Andi')
            ->assertSee('Budi')
            ->assertSee('Menunggu')
            ->assertSee('Diterima');
    }

    public function test_dashboard_filters_by_status(): void
    {
        $admin = User::factory()->create();
        Reservasi::factory()->create(['nama' => 'Andi Pending']);
        Reservasi::factory()->diterima()->create(['nama' => 'Budi Diterima']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['status' => 'diterima']))
            ->assertOk()
            ->assertSee('Budi Diterima')
            ->assertDontSee('Andi Pending');
    }

    public function test_admin_can_update_reservation_status(): void
    {
        $admin = User::factory()->create();
        $reservasi = Reservasi::factory()->create();

        $response = $this->actingAs($admin)->patch(
            route('admin.reservasi.update', $reservasi),
            ['status' => 'diterima'],
        );

        $response->assertRedirect();
        $this->assertDatabaseHas('reservasis', [
            'id' => $reservasi->id,
            'status' => 'diterima',
        ]);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $admin = User::factory()->create();
        $reservasi = Reservasi::factory()->create();

        $response = $this->actingAs($admin)->patch(
            route('admin.reservasi.update', $reservasi),
            ['status' => 'unknown'],
        );

        $response->assertSessionHasErrors(['status' => 'Status tidak valid.']);
        $this->assertDatabaseHas('reservasis', [
            'id' => $reservasi->id,
            'status' => 'pending',
        ]);
    }

    public function test_admin_can_delete_reservation(): void
    {
        $admin = User::factory()->create();
        $reservasi = Reservasi::factory()->create();

        $response = $this->actingAs($admin)->delete(
            route('admin.reservasi.destroy', $reservasi),
        );

        $response->assertRedirect();
        $this->assertDatabaseMissing('reservasis', ['id' => $reservasi->id]);
    }
}
