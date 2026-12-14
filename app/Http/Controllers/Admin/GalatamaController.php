<?php

namespace App\Http\Controllers\Admin;

use App\GalatamaSesi;
use App\GalatamaUmpan;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGalatamaTangkapanRequest;
use App\Models\GalatamaTangkapan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class GalatamaController extends Controller
{
    public function index(): View
    {
        return view('admin.galatama', [
            'tangkapans' => GalatamaTangkapan::query()->latest()->get(),
            'sesiOptions' => GalatamaSesi::cases(),
            'umpanWajib' => GalatamaUmpan::KikiRiri,
            'totalTangkapan' => GalatamaTangkapan::query()->count(),
        ]);
    }

    public function store(StoreGalatamaTangkapanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        GalatamaTangkapan::query()->create([
            'sesi' => $request->enum('sesi', GalatamaSesi::class),
            'nama_peserta' => $data['nama_peserta'],
            'berat' => $data['berat'],
            'umpan' => $request->enum('umpan', GalatamaUmpan::class),
        ]);

        return back()->with('sukses', "Tangkapan {$data['nama_peserta']} berhasil dicatat.");
    }

    public function destroy(GalatamaTangkapan $tangkapan): RedirectResponse
    {
        $tangkapan->delete();

        return back()->with('sukses', 'Data tangkapan dihapus.');
    }

    public function reset(): RedirectResponse
    {
        GalatamaTangkapan::query()->delete();

        return back()->with('sukses', 'Galatama direset. Permainan baru siap dimulai.');
    }
}
