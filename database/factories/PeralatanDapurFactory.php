<?php

namespace Database\Factories;

use App\Models\PeralatanDapur;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PeralatanDapur>
 */
class PeralatanDapurFactory extends Factory
{
    /**
     * Keep generated combinations distinct because the table has a unique
     * (name, material) constraint.
     */
    private static int $sequence = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $items = [
            ['name' => 'Wajan Anti Lengket', 'material' => 'Teflon'],
            ['name' => 'Panci Stainless Steel', 'material' => 'Stainless Steel'],
            ['name' => 'Spatula Kayu', 'material' => 'Kayu'],
            ['name' => 'Talenan Plastik', 'material' => 'Plastik'],
            ['name' => 'Pisau Dapur', 'material' => 'Baja'],
            ['name' => 'Saringan Minyak', 'material' => 'Aluminium'],
            ['name' => 'Parutan Keju', 'material' => 'Stainless Steel'],
            ['name' => 'Sendok Sayur', 'material' => 'Silikon'],
        ];

        $item = $items[self::$sequence % count($items)];
        self::$sequence++;

        return [
            'name' => $item['name'],
            'material' => $item['material'],
            'stock' => fake()->numberBetween(1, 100),
        ];
    }
}
