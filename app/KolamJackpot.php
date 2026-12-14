<?php

namespace App;

enum KolamJackpot: string
{
    case Lele = 'lele';
    case Galatama = 'galatama';

    public function label(): string
    {
        return match ($this) {
            self::Lele => 'Kolam Lele',
            self::Galatama => 'Kolam Galatama',
        };
    }
}
