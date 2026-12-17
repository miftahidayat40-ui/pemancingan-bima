<?php

namespace Tests\Feature;

use App\Models\PeralatanDapur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PeralatanDapurApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_returns_201(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Miftahul Hidayat',
            'email' => 'miftahul@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Registrasi berhasil.')
            ->assertJsonPath('user.email', 'miftahul@example.com')
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email']]);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'miftahul@example.com']);

        $response = $this->postJson('/api/register', [
            'name' => 'Miftahul Hidayat',
            'email' => 'miftahul@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email'])
            ->assertJsonPath('errors.email.0', 'Email sudah terdaftar.');
    }

    public function test_login_returns_200(): void
    {
        User::factory()->create([
            'email' => 'miftahul@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'miftahul@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Login berhasil.')
            ->assertJsonStructure(['token', 'token_type', 'user']);
    }

    public function test_login_with_wrong_password_returns_401(): void
    {
        User::factory()->create([
            'email' => 'miftahul@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'miftahul@example.com',
            'password' => 'salah',
        ]);

        $response->assertStatus(401)->assertJsonPath('message', 'Email atau password salah.');
    }

    public function test_index_returns_200(): void
    {
        PeralatanDapur::factory()->count(2)->create();

        $this->getJson('/api/peralatan-dapur')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_show_returns_200(): void
    {
        $item = PeralatanDapur::factory()->create();

        $this->getJson("/api/peralatan-dapur/{$item->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $item->id);
    }

    public function test_store_without_token_returns_401(): void
    {
        $this->postJson('/api/peralatan-dapur', [
            'name' => 'Wajan',
            'material' => 'Teflon',
            'stock' => 5,
        ])->assertStatus(401);
    }

    public function test_store_with_token_returns_201(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/peralatan-dapur', [
            'name' => 'Wajan',
            'material' => 'Teflon',
            'stock' => 5,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Wajan')
            ->assertJsonPath('data.material', 'Teflon')
            ->assertJsonPath('data.stock', 5);

        $this->assertDatabaseHas('peralatan_dapurs', ['name' => 'Wajan', 'material' => 'Teflon']);
    }

    public function test_store_rejects_duplicate_name_and_material_with_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        PeralatanDapur::factory()->create(['name' => 'Wajan', 'material' => 'Teflon', 'stock' => 1]);

        $this->postJson('/api/peralatan-dapur', [
            'name' => 'Wajan',
            'material' => 'Teflon',
            'stock' => 5,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name'])
            ->assertJsonPath('errors.name.0', 'Peralatan dengan nama dan material yang sama sudah ada.');
    }

    public function test_store_invalid_data_returns_422(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/peralatan-dapur', [
            'name' => '',
            'material' => '',
            'stock' => -1,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'material', 'stock'])
            ->assertJsonPath('errors.name.0', 'Nama peralatan wajib diisi.')
            ->assertJsonPath('errors.material.0', 'Material wajib diisi.')
            ->assertJsonPath('errors.stock.0', 'Stok tidak boleh kurang dari 0.');
    }

    public function test_update_with_put_returns_200(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $item = PeralatanDapur::factory()->create(['name' => 'Panci', 'material' => 'Baja', 'stock' => 2]);

        $this->putJson("/api/peralatan-dapur/{$item->id}", [
            'name' => 'Panci Besar',
            'material' => 'Stainless Steel',
            'stock' => 10,
        ])->assertOk()->assertJsonPath('data.name', 'Panci Besar');
    }

    public function test_update_with_patch_returns_200(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $item = PeralatanDapur::factory()->create(['stock' => 2]);

        $this->patchJson("/api/peralatan-dapur/{$item->id}", [
            'stock' => 20,
        ])->assertOk()->assertJsonPath('data.stock', 20);
    }

    public function test_show_missing_returns_404(): void
    {
        $this->getJson('/api/peralatan-dapur/99999')->assertStatus(404);
    }

    public function test_destroy_with_token_returns_204(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $item = PeralatanDapur::factory()->create();

        $this->deleteJson("/api/peralatan-dapur/{$item->id}")->assertNoContent();
        $this->assertDatabaseMissing('peralatan_dapurs', ['id' => $item->id]);
    }

    public function test_show_deleted_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $item = PeralatanDapur::factory()->create();
        $item->delete();

        $this->getJson("/api/peralatan-dapur/{$item->id}")->assertStatus(404);
    }

    public function test_profile_with_valid_token_returns_200(): void
    {
        Sanctum::actingAs(User::factory()->create(['email' => 'miftahul@example.com']));

        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('user.email', 'miftahul@example.com');
    }

    public function test_profile_with_fake_token_returns_401(): void
    {
        $this->withHeader('Authorization', 'Bearer token-palsu')
            ->getJson('/api/profile')
            ->assertStatus(401);
    }

    public function test_logout_returns_200(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout berhasil.');
    }

    public function test_profile_after_logout_returns_401(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/logout')->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/profile')
            ->assertStatus(401);
    }
}
