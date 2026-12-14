<?php

namespace Database\Factories;

use App\Models\Reservasi;
use App\ReservasiStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservasi>
 */
class ReservasiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'whatsapp' => '0812'.fake()->numerify('########'),
            'kolam' => fake()->randomElement([
                'Kolam Harian',
                'Kolam Galatama',
            ]),
            'tanggal' => fake()->dateTimeBetween('now', '+1 month'),
            'jumlah' => fake()->numberBetween(1, 10),
            'status' => ReservasiStatus::Pending,
        ];
    }

    public function diterima(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservasiStatus::Diterima,
        ]);
    }

    public function ditolak(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservasiStatus::Ditolak,
        ]);
    }
}
