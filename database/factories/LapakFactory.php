<?php

namespace Database\Factories;

use App\LapakStatus;
use App\Models\Lapak;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lapak>
 */
class LapakFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nomor' => fake()->unique()->numberBetween(1, 40),
            'status' => LapakStatus::Tersedia,
        ];
    }

    public function terisi(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LapakStatus::Terisi,
        ]);
    }
}
