<?php

namespace App\Models;

use App\GalatamaSesi;
use App\GalatamaUmpan;
use Illuminate\Database\Eloquent\Model;

class GalatamaTangkapan extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'sesi',
        'nama_peserta',
        'berat',
        'umpan',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'sesi' => GalatamaSesi::class,
        'berat' => 'float',
        'umpan' => GalatamaUmpan::class,
    ];
}
