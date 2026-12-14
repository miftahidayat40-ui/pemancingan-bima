<?php

namespace App\Http\Controllers;

use App\GalatamaUmpan;
use App\Models\Jackpot;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home', [
            'kolam' => config('pemancingan.kolam'),
            'fasilitas' => config('pemancingan.fasilitas'),
            'umpanGalatama' => GalatamaUmpan::KikiRiri,
            'jackpots' => Jackpot::peta(),
        ]);
    }
}
