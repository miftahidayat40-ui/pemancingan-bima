<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservasi;
use App\ReservasiStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->enum('status', ReservasiStatus::class);

        $query = Reservasi::query();

        if ($statusFilter !== null) {
            $query->where('status', $statusFilter->value);
        }

        $reservasis = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $statusCounts = Reservasi::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.dashboard', [
            'reservasis' => $reservasis,
            'counts' => [
                'semua' => Reservasi::count(),
                'pending' => (int) $statusCounts->get(ReservasiStatus::Pending->value, 0),
                'diterima' => (int) $statusCounts->get(ReservasiStatus::Diterima->value, 0),
                'ditolak' => (int) $statusCounts->get(ReservasiStatus::Ditolak->value, 0),
            ],
            'statusOptions' => ReservasiStatus::options(),
            'statusFilter' => $statusFilter,
        ]);
    }
}
