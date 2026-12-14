<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateLapakStatusRequest;
use App\Http\Requests\GuncangLapakRequest;
use App\LapakStatus;
use App\Models\Lapak;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LapakController extends Controller
{
    public function index(): View
    {
        $lapaks = Lapak::orderBy('nomor')->get();

        return view('admin.lapak', [
            'lapaks' => $lapaks,
            'statusOptions' => LapakStatus::cases(),
            'tersedia' => $lapaks->where('status', LapakStatus::Tersedia)->count(),
            'terisi' => $lapaks->where('status', LapakStatus::Terisi)->count(),
        ]);
    }

    public function guncang(GuncangLapakRequest $request): RedirectResponse
    {
        $namaList = collect(preg_split('/\R/u', $request->validated('nama')) ?: [])
            ->map(fn (string $nama): string => trim($nama))
            ->filter()
            ->values();

        if ($namaList->isEmpty()) {
            return back()->withErrors([
                'nama' => 'Minimal satu nama wajib diisi.',
            ]);
        }

        $mode = $request->validated('mode');
        $semuaTersedia = Lapak::query()
            ->where('status', LapakStatus::Tersedia)
            ->get();

        if ($namaList->count() > $semuaTersedia->count()) {
            return back()->withErrors([
                'nama' => "Jumlah nama ({$namaList->count()}) melebihi lapak tersedia ({$semuaTersedia->count()}).",
            ]);
        }

        $lapakTerpilih = $mode === 'acak'
            ? $semuaTersedia->shuffle()->take($namaList->count())->values()
            : $this->pilihLapakGenapGanjil($semuaTersedia, $mode, $namaList->count());

        DB::transaction(function () use ($namaList, $lapakTerpilih): void {
            $namaAcak = $namaList->shuffle()->values();

            foreach ($lapakTerpilih as $index => $lapak) {
                $lapak->update([
                    'status' => LapakStatus::Terisi,
                    'nama_pengisi' => $namaAcak->get($index),
                ]);
            }
        });

        $labelMode = ['acak' => 'Acak', 'genap' => 'Genap', 'ganjil' => 'Ganjil'][$mode];

        return back()->with('sukses', "{$namaList->count()} nama berhasil diguncang (mode {$labelMode}).");
    }

    public function reset(): RedirectResponse
    {
        Lapak::query()->update([
            'status' => LapakStatus::Tersedia,
            'nama_pengisi' => null,
        ]);

        return back()->with('sukses', 'Semua lapak berhasil direset menjadi tersedia.');
    }

    public function update(UpdateLapakStatusRequest $request, Lapak $lapak): RedirectResponse
    {
        $status = $request->enum('status', LapakStatus::class);

        $lapak->update([
            'status' => $status,
            'nama_pengisi' => $status === LapakStatus::Tersedia ? null : $lapak->nama_pengisi,
        ]);

        return back()->with('sukses', "Status lapak {$lapak->nomor} berhasil diperbarui.");
    }

    /**
     * @param  Collection<int, Lapak>  $lapaks
     * @return Collection<int, Lapak>
     */
    private function pilihLapakGenapGanjil(Collection $lapaks, string $mode, int $jumlah): Collection
    {
        $parity = $mode === 'genap' ? 0 : 1;

        $prefer = $lapaks
            ->filter(fn (Lapak $lapak): bool => $lapak->nomor % 2 === $parity)
            ->shuffle()
            ->values();

        $terpilih = $prefer->take($jumlah);

        if ($terpilih->count() < $jumlah) {
            $cadangan = $lapaks
                ->reject(fn (Lapak $lapak): bool => $lapak->nomor % 2 === $parity)
                ->shuffle()
                ->values();

            $terpilih = $terpilih->concat($cadangan->take($jumlah - $terpilih->count()));
        }

        return $terpilih->values();
    }
}
