<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateJackpotRequest;
use App\KolamJackpot;
use App\Models\Jackpot;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class JackpotController extends Controller
{
    public function index(): View
    {
        return view('admin.jackpot', [
            'jackpots' => Jackpot::peta(),
            'kolamOptions' => KolamJackpot::cases(),
        ]);
    }

    public function update(UpdateJackpotRequest $request): RedirectResponse
    {
        $nominal = $request->validated('nominal');

        foreach (KolamJackpot::cases() as $kolam) {
            Jackpot::query()->updateOrCreate(
                ['kolam' => $kolam],
                ['nominal' => $nominal[$kolam->value]],
            );
        }

        return back()->with('sukses', 'Nominal jackpot berhasil diperbarui.');
    }
}
