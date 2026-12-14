<?php

namespace App;

enum ReservasiStatus: string
{
    case Pending = 'pending';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Pending->value => 'Menunggu',
            self::Diterima->value => 'Diterima',
            self::Ditolak->value => 'Ditolak',
        ];
    }

    public function label(): string
    {
        return self::options()[$this->value];
    }
}
