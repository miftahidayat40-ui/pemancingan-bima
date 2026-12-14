<?php

namespace App;

enum GalatamaUmpan: string
{
    case KikiRiri = 'kiki riri';

    public function label(): string
    {
        return 'Kiki Riri';
    }
}
