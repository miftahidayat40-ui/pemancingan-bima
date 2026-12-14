<?php

namespace App\Http\Controllers;

use App\GalatamaSesi;
use App\GalatamaUmpan;
use App\KolamJackpot;
use App\Models\GalatamaTangkapan;
use App\Models\Jackpot;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

class GalatamaController extends Controller
{
    public function index(): View
    {
        return view('galatama.index', $this->ringkasan());
    }

    public function live(): Response
    {
        $html = view('galatama.partials.scoreboard', $this->ringkasan())->render();

        return response($html)->header('Cache-Control', 'no-store');
    }

    /**
     * @return array<string, mixed>
     */
    private function ringkasan(): array
    {
        $jackpots = Jackpot::peta();
        $tangkapans = GalatamaTangkapan::query()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $juaraOverall = $tangkapans
            ->sortByDesc(fn (GalatamaTangkapan $tangkapan): float => $tangkapan->berat)
            ->take(2)
            ->values();

        $juaraSesi = [];
        $beratPertama = [];

        foreach (GalatamaSesi::cases() as $sesi) {
            $diSesi = $tangkapans->where('sesi', $sesi)->values();

            $beratPertama[$sesi->value] = $diSesi->first();
            $juaraSesi[$sesi->value] = $diSesi
                ->sortByDesc(fn (GalatamaTangkapan $tangkapan): float => $tangkapan->berat)
                ->first();
        }

        return [
            'juaraOverall' => $juaraOverall,
            'juaraSesi' => $juaraSesi,
            'beratPertama' => $beratPertama,
            'totalTangkapan' => $tangkapans->count(),
            'sesiOptions' => GalatamaSesi::cases(),
            'umpanWajib' => GalatamaUmpan::KikiRiri,
            'jackpotGalatama' => $jackpots->get(KolamJackpot::Galatama->value)?->nominal ?? 0,
        ];
    }
}
