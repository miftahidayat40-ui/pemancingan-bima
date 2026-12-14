<?php

namespace App\Models;

use App\KolamJackpot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Jackpot extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'kolam',
        'nominal',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'kolam' => KolamJackpot::class,
        'nominal' => 'float',
    ];

    /**
     * Jackpot yang sudah diindeks berdasarkan kunci kolam.
     *
     * @return Collection<string, Jackpot>
     */
    public static function peta(): Collection
    {
        return static::query()
            ->get()
            ->keyBy(fn (Jackpot $jackpot): string => $jackpot->kolam->value);
    }
}
