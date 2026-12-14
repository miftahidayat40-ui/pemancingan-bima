<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateReservasiStatusRequest;
use App\Models\Reservasi;
use App\ReservasiStatus;
use Illuminate\Http\RedirectResponse;

class ReservasiController extends Controller
{
    public function update(UpdateReservasiStatusRequest $request, Reservasi $reservasi): RedirectResponse
    {
        $reservasi->update([
            'status' => $request->enum('status', ReservasiStatus::class),
        ]);

        return back()->with('sukses', 'Status reservasi berhasil diperbarui.');
    }

    public function destroy(Reservasi $reservasi): RedirectResponse
    {
        $reservasi->delete();

        return back()->with('sukses', 'Reservasi berhasil dihapus.');
    }
}
