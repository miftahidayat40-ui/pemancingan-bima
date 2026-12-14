<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReservasiRequest;
use App\Models\Reservasi;
use App\ReservasiStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReservasiController extends Controller
{
    /**
     * Tanggal yang sudah diterima untuk satu kolam, dipakai form reservasi.
     */
    public function bookedDates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kolam' => ['required', 'string', Rule::in(array_column(config('pemancingan.kolam'), 'nama'))],
        ]);

        $tanggal = Reservasi::query()
            ->where('kolam', $validated['kolam'])
            ->where('status', ReservasiStatus::Diterima)
            ->pluck('tanggal')
            ->map(fn (mixed $item): string => $item instanceof \DateTimeInterface
                ? $item->format('Y-m-d')
                : (string) $item)
            ->values();

        return response()
            ->json(['tanggal' => $tanggal])
            ->header('Cache-Control', 'no-store');
    }

    public function store(StoreReservasiRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $reservasi = Reservasi::create([
            'nama' => $data['nama'],
            'whatsapp' => $data['whatsapp'],
            'kolam' => $data['kolam'],
            'tanggal' => $data['tanggal'],
            'jumlah' => $data['jumlah'],
            'status' => ReservasiStatus::Pending,
        ]);

        return back()->with(
            'sukses',
            "Terima kasih, {$reservasi->nama}! Reservasi #{$reservasi->id} untuk {$reservasi->kolam} pada {$reservasi->tanggal->format('d M Y')} sudah kami terima. Kami akan konfirmasi lewat WhatsApp.",
        );
    }
}
