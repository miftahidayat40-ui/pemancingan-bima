<?php

namespace App;

enum GalatamaSesi: int
{
    case Satu = 1;
    case Dua = 2;

    public function label(): string
    {
        return "Sesi {$this->value}";
    }
}
