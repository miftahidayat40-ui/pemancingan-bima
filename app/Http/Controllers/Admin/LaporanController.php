<?php

namespace App\Http\Controllers\Admin;

use App\GalatamaSesi;
use App\Http\Controllers\Controller;
use App\Http\Requests\LaporanHarianRequest;
use App\Reports\LaporanHarian;
use App\Reports\LaporanHarianWord;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

class LaporanController extends Controller
{
    public function index(LaporanHarianRequest $request, LaporanHarian $laporan): View
    {
        $dari = $request->validated('dari');
        $sampai = $request->validated('sampai');
        $harian = $laporan->harian($dari, $sampai);

        return view('admin.laporan', [
            'harian' => $harian,
            'ringkasan' => $laporan->ringkasan($harian),
            'dari' => $dari,
            'sampai' => $sampai,
            'sesiOptions' => GalatamaSesi::cases(),
        ]);
    }

    public function word(LaporanHarianRequest $request, LaporanHarianWord $word): Response
    {
        $dari = $request->validated('dari');
        $sampai = $request->validated('sampai');

        return response($word->build($dari, $sampai), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="'.$this->namaBerkas($dari, $sampai).'"',
        ]);
    }

    private function namaBerkas(?string $dari, ?string $sampai): string
    {
        $bagian = match (true) {
            $dari !== null && $sampai !== null => "{$dari}-sampai-{$sampai}",
            $dari !== null => "sejak-{$dari}",
            $sampai !== null => "sampai-{$sampai}",
            default => 'semua-tanggal',
        };

        return "Laporan-Harian-Kolam-Pemancingan-Bima-{$bagian}.docx";
    }
}
