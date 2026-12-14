<?php

namespace App;

enum LapakStatus: string
{
    case Tersedia = 'tersedia';
    case Terisi = 'terisi';

    public function label(): string
    {
        return $this === self::Tersedia ? 'Tersedia' : 'Terisi';
    }
}
