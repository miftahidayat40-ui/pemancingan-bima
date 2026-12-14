<?php

namespace Database\Seeders;

use App\KolamJackpot;
use App\Models\Jackpot;
use Illuminate\Database\Seeder;

class JackpotSeeder extends Seeder
{
    public function run(): void
    {
        $nominalAwal = [
            KolamJackpot::Lele->value => 500000,
            KolamJackpot::Galatama->value => 1000000,
        ];

        foreach (KolamJackpot::cases() as $kolam) {
            Jackpot::updateOrCreate(
                ['kolam' => $kolam],
                ['nominal' => $nominalAwal[$kolam->value]],
            );
        }
    }
}
