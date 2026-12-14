<?php

namespace App\Models;

use App\ReservasiStatus;
use Database\Factories\ReservasiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservasi extends Model
{
    /** @use HasFactory<ReservasiFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'whatsapp',
        'kolam',
        'tanggal',
        'jumlah',
        'status',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'jumlah' => 'integer',
            'status' => ReservasiStatus::class,
        ];
    }

    public function whatsappLink(): string
    {
        $digits = preg_replace('/\D/', '', $this->whatsapp) ?? '';

        if (str_starts_with($digits, '0')) {
            return 'https://wa.me/62'.substr($digits, 1);
        }

        return 'https://wa.me/'.$digits;
    }
}
