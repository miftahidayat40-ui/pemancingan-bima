<?php

namespace Database\Seeders;

use App\Models\PeralatanDapur;
use Illuminate\Database\Seeder;

class PeralatanDapurSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Wajan Anti Lengket', 'material' => 'Teflon', 'stock' => 12],
            ['name' => 'Panci Stainless Steel', 'material' => 'Stainless Steel', 'stock' => 8],
            ['name' => 'Spatula Kayu', 'material' => 'Kayu', 'stock' => 25],
            ['name' => 'Talenan Plastik', 'material' => 'Plastik', 'stock' => 30],
            ['name' => 'Pisau Dapur', 'material' => 'Baja', 'stock' => 15],
            ['name' => 'Saringan Minyak', 'material' => 'Stainless Steel', 'stock' => 10],
        ];

        foreach ($items as $item) {
            PeralatanDapur::query()->updateOrCreate(
                ['name' => $item['name'], 'material' => $item['material']],
                ['stock' => $item['stock']],
            );
        }
    }
}
