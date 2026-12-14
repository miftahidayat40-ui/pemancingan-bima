<?php

namespace App\Reports;

use App\GalatamaSesi;
use App\KolamJackpot;
use App\LapakStatus;
use App\Models\GalatamaTangkapan;
use App\Models\Jackpot;
use App\Models\Lapak;
use App\Models\Reservasi;
use App\ReservasiStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Menyusun rekap harian untuk laporan admin.
 */
class LaporanHarian
{
    public const ZONA_WAKTU = 'Asia/Jakarta';

    private const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private const BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Rekap setiap tanggal dalam rentang, urut dari tanggal paling awal.
     *
     * Tanggal hari ini selalu disertakan agar laporan harian tetap bisa diunduh
     * meskipun belum ada reservasi atau tangkapan.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function harian(?string $dari = null, ?string $sampai = null): Collection
    {
        $reservasis = $this->reservasiQuery($dari, $sampai)
            ->get()
            ->groupBy(fn (Reservasi $reservasi): string => $reservasi->tanggal->format('Y-m-d'));

        $tangkapans = GalatamaTangkapan::query()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (GalatamaTangkapan $tangkapan): string => $tangkapan->created_at
                ->timezone(self::ZONA_WAKTU)
                ->format('Y-m-d'))
            ->filter(fn (Collection $items, string $tanggal): bool => ($dari === null || $tanggal >= $dari)
                && ($sampai === null || $tanggal <= $sampai));

        $hariIni = CarbonImmutable::now(self::ZONA_WAKTU)->format('Y-m-d');

        $tanggal = $reservasis->keys()
            ->merge($tangkapans->keys())
            ->when(($dari === null || $hariIni >= $dari) && ($sampai === null || $hariIni <= $sampai), fn (Collection $tanggal): Collection => $tanggal->push($hariIni))
            ->unique()
            ->sort()
            ->values();

        $lapaks = Lapak::query()->orderBy('nomor')->get();
        $jackpots = Jackpot::peta();

        return $tanggal->map(fn (string $tgl): array => [
            'tanggal' => $tgl,
            'label' => $this->labelTanggal($tgl),
            'galatama' => $this->rekapGalatama($tangkapans->get($tgl, collect())),
            'reservasi' => $this->rekapReservasi($reservasis->get($tgl, collect())),
            'lapak' => $this->rekapLapak($lapaks),
            'jackpot' => [
                'lele' => (float) ($jackpots->get(KolamJackpot::Lele->value)?->nominal ?? 0),
                'galatama' => (float) ($jackpots->get(KolamJackpot::Galatama->value)?->nominal ?? 0),
            ],
        ])->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $harian
     * @return array<string, int|float>
     */
    public function ringkasan(Collection $harian): array
    {
        return [
            'hari' => $harian->count(),
            'tangkapan' => (int) $harian->sum(fn (array $hari): int => $hari['galatama']['total']),
            'berat' => (float) $harian->sum(fn (array $hari): float => $hari['galatama']['berat']),
            'reservasi' => (int) $harian->sum(fn (array $hari): int => $hari['reservasi']['total']),
            'pemancing' => (int) $harian->sum(fn (array $hari): int => $hari['reservasi']['pemancing']),
        ];
    }

    public function labelTanggal(string $tanggal): string
    {
        $date = CarbonImmutable::parse($tanggal, self::ZONA_WAKTU);

        return self::HARI[$date->dayOfWeek].', '.$date->day.' '.self::BULAN[$date->month].' '.$date->year;
    }

    /**
     * @return Builder<Reservasi>
     */
    private function reservasiQuery(?string $dari, ?string $sampai): Builder
    {
        return Reservasi::query()
            ->when($dari !== null, fn (Builder $query): Builder => $query->where('tanggal', '>=', $dari))
            ->when($sampai !== null, fn (Builder $query): Builder => $query->where('tanggal', '<=', $sampai))
            ->orderBy('tanggal')
            ->orderBy('id');
    }

    /**
     * @param  Collection<int, GalatamaTangkapan>  $tangkapans
     * @return array<string, mixed>
     */
    private function rekapGalatama(Collection $tangkapans): array
    {
        $juaraSesi = [];

        foreach (GalatamaSesi::cases() as $sesi) {
            $juaraSesi[$sesi->value] = $tangkapans
                ->where('sesi', $sesi)
                ->sortByDesc(fn (GalatamaTangkapan $tangkapan): float => $tangkapan->berat)
                ->first();
        }

        return [
            'total' => $tangkapans->count(),
            'berat' => (float) $tangkapans->sum(fn (GalatamaTangkapan $tangkapan): float => $tangkapan->berat),
            'juaraSesi' => $juaraSesi,
            'juaraOverall' => $tangkapans
                ->sortByDesc(fn (GalatamaTangkapan $tangkapan): float => $tangkapan->berat)
                ->take(2)
                ->values(),
            'rows' => $tangkapans
                ->sortBy([
                    fn (GalatamaTangkapan $a, GalatamaTangkapan $b): int => $a->sesi->value <=> $b->sesi->value,
                    fn (GalatamaTangkapan $a, GalatamaTangkapan $b): int => $b->berat <=> $a->berat,
                ])
                ->values(),
        ];
    }

    /**
     * @param  Collection<int, Reservasi>  $reservasis
     * @return array<string, mixed>
     */
    private function rekapReservasi(Collection $reservasis): array
    {
        return [
            'total' => $reservasis->count(),
            'pemancing' => (int) $reservasis
                ->where('status', ReservasiStatus::Diterima)
                ->sum(fn (Reservasi $reservasi): int => $reservasi->jumlah),
            'status' => [
                ReservasiStatus::Pending->value => $reservasis->where('status', ReservasiStatus::Pending)->count(),
                ReservasiStatus::Diterima->value => $reservasis->where('status', ReservasiStatus::Diterima)->count(),
                ReservasiStatus::Ditolak->value => $reservasis->where('status', ReservasiStatus::Ditolak)->count(),
            ],
            'rows' => $reservasis->values(),
        ];
    }

    /**
     * @param  Collection<int, Lapak>  $lapaks
     * @return array<string, mixed>
     */
    private function rekapLapak(Collection $lapaks): array
    {
        return [
            'tersedia' => $lapaks->where('status', LapakStatus::Tersedia)->count(),
            'terisi' => $lapaks->where('status', LapakStatus::Terisi)->count(),
            'terisiDetail' => $lapaks->where('status', LapakStatus::Terisi)->values(),
        ];
    }
}
