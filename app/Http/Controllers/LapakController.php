<?php

namespace App\Http\Controllers;

use App\LapakStatus;
use App\Models\Lapak;
use Illuminate\Contracts\View\View;

class LapakController extends Controller
{
    public function index(): View
    {
        $lapaks = Lapak::orderBy('nomor')->get();

        return view('lapak.index', [
            'lapaks' => $lapaks,
            'tersedia' => $lapaks->where('status', LapakStatus::Tersedia)->count(),
            'terisi' => $lapaks->where('status', LapakStatus::Terisi)->count(),
        ]);
    }
}
