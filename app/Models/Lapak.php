<?php

namespace App\Models;

use App\LapakStatus;
use Database\Factories\LapakFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lapak extends Model
{
    /** @use HasFactory<LapakFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nomor',
        'status',
        'nama_pengisi',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'tersedia',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nomor' => 'integer',
            'status' => LapakStatus::class,
        ];
    }
}
