<?php

namespace Database\Seeders;

use App\LapakStatus;
use App\Models\Lapak;
use Illuminate\Database\Seeder;

class LapakSeeder extends Seeder
{
    public function run(): void
    {
        foreach (range(1, 40) as $nomor) {
            Lapak::updateOrCreate(
                ['nomor' => $nomor],
                ['status' => LapakStatus::Tersedia],
            );
        }
    }
}
