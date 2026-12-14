<?php

namespace App\Reports;

use App\GalatamaSesi;
use App\Models\GalatamaTangkapan;
use App\Models\Lapak;
use App\Models\Reservasi;
use App\Support\Docx\WordDocument;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Mengubah rekap harian menjadi berkas Word (.docx).
 */
class LaporanHarianWord
{
    public function __construct(private readonly LaporanHarian $laporan) {}

    public function build(?string $dari = null, ?string $sampai = null): string
    {
        $harian = $this->laporan->harian($dari, $sampai);
        $ringkasan = $this->laporan->ringkasan($harian);

        $doc = (new WordDocument)
            ->title('Laporan Harian '.config('pemancingan.nama'))
            ->subtitle(config('pemancingan.alamat').' | WhatsApp '.config('pemancingan.whatsapp'))
            ->paragraph('Periode laporan: '.$this->periode($harian, $dari, $sampai))
            ->paragraph('Dibuat: '.CarbonImmutable::now(LaporanHarian::ZONA_WAKTU)->format('d/m/Y H:i').' WIB')
            ->paragraph('Zona waktu: WIB (Asia/Jakarta)')
            ->heading('Ringkasan', 1)
            ->table(
                ['Hari laporan', 'Tangkapan galatama', 'Total berat', 'Reservasi', 'Pemancing diterima'],
                [[
                    $ringkasan['hari'].' hari',
                    $ringkasan['tangkapan'].' tangkapan',
                    $this->kilogram($ringkasan['berat']),
                    $ringkasan['reservasi'],
                    $ringkasan['pemancing'].' orang',
                ]],
                [1.2, 1.6, 1.2, 1, 1.2],
            );

        if ($harian->isEmpty()) {
            $doc->paragraph('Tidak ada reservasi maupun tangkapan galatama pada rentang tanggal ini.');

            return $doc->build();
        }

        foreach ($harian as $hari) {
            $doc->pageBreak()->heading($hari['label'], 1);

            $this->bagianGalatama($doc, $hari);
            $this->bagianReservasi($doc, $hari);
            $this->bagianLapak($doc, $hari);
            $this->bagianJackpot($doc, $hari);
        }

        $doc->pageBreak()
            ->heading('Catatan', 1)
            ->paragraph('Status 40 lapak dan nominal jackpot merupakan kondisi terkini saat laporan diunduh, bukan riwayat pada tanggal laporan.')
            ->paragraph('Laporan ini dibuat otomatis oleh aplikasi '.config('pemancingan.nama').'.');

        return $doc->build();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $harian
     */
    private function periode(Collection $harian, ?string $dari, ?string $sampai): string
    {
        if ($dari !== null && $sampai !== null) {
            return $this->laporan->labelTanggal($dari).' sampai '.$this->laporan->labelTanggal($sampai);
        }

        if ($dari !== null) {
            return 'Sejak '.$this->laporan->labelTanggal($dari);
        }

        if ($sampai !== null) {
            return 'Sampai '.$this->laporan->labelTanggal($sampai);
        }

        if ($harian->isEmpty()) {
            return 'Semua tanggal (belum ada data)';
        }

        return $harian->first()['label'].' sampai '.$harian->last()['label'];
    }

    /**
     * @param  array<string, mixed>  $hari
     */
    private function bagianGalatama(WordDocument $doc, array $hari): void
    {
        $galatama = $hari['galatama'];

        $doc->heading('1. Galatama', 2)
            ->paragraph('Total tangkapan: '.$galatama['total'].' tangkapan | Total berat: '.$this->kilogram($galatama['berat']));

        foreach (GalatamaSesi::cases() as $sesi) {
            $juara = $galatama['juaraSesi'][$sesi->value] ?? null;

            $doc->paragraph($sesi->label().' - Juara: '.($juara instanceof GalatamaTangkapan
                ? $juara->nama_peserta.' ('.$this->kilogram($juara->berat).')'
                : 'belum ada tangkapan'));
        }

        $doc->paragraph('Juara umum 1 & 2: '.$this->daftarJuara($galatama['juaraOverall']));
        $doc->paragraph('Jackpot Kolam Galatama saat ini: '.$this->rupiah($hari['jackpot']['galatama']));

        if ($galatama['rows']->isEmpty()) {
            $doc->paragraph('Belum ada tangkapan galatama pada tanggal ini.');

            return;
        }

        $doc->table(
            ['No', 'Sesi', 'Peserta', 'Berat (kg)', 'Umpan', 'Waktu'],
            $galatama['rows']->map(fn (GalatamaTangkapan $tangkapan, int $index): array => [
                $index + 1,
                $tangkapan->sesi->label(),
                $tangkapan->nama_peserta,
                number_format($tangkapan->berat, 2, ',', '.'),
                $tangkapan->umpan->label(),
                $tangkapan->created_at->timezone(LaporanHarian::ZONA_WAKTU)->format('H:i').' WIB',
            ])->all(),
            [0.7, 0.9, 2.2, 1.2, 1.3, 1.6],
        );
    }

    /**
     * @param  array<string, mixed>  $hari
     */
    private function bagianReservasi(WordDocument $doc, array $hari): void
    {
        $reservasi = $hari['reservasi'];

        $doc->heading('2. Reservasi', 2)
            ->paragraph('Total reservasi: '.$reservasi['total'].' | Total pemancing diterima: '.$reservasi['pemancing'].' orang')
            ->paragraph('Status: '.$reservasi['status']['pending'].' menunggu | '
                .$reservasi['status']['diterima'].' diterima | '
                .$reservasi['status']['ditolak'].' ditolak');

        if ($reservasi['rows']->isEmpty()) {
            $doc->paragraph('Tidak ada reservasi pada tanggal ini.');

            return;
        }

        $doc->table(
            ['ID', 'Nama', 'WhatsApp', 'Kolam', 'Jumlah', 'Status'],
            $reservasi['rows']->map(fn (Reservasi $item): array => [
                '#'.$item->id,
                $item->nama,
                $item->whatsapp,
                $item->kolam,
                $item->jumlah.' orang',
                $item->status->label(),
            ])->all(),
            [0.8, 2.3, 2, 2, 1.2, 1.2],
        );
    }

    /**
     * @param  array<string, mixed>  $hari
     */
    private function bagianLapak(WordDocument $doc, array $hari): void
    {
        $lapak = $hari['lapak'];

        $doc->heading('3. Guncang 40 Lapak', 2)
            ->paragraph('Kondisi saat laporan dibuat: '.$lapak['terisi'].' lapak terisi dan '
                .$lapak['tersedia'].' lapak tersedia dari 40 lapak.');

        if ($lapak['terisiDetail']->isEmpty()) {
            return;
        }

        $doc->table(
            ['Lapak', 'Nama pengisi'],
            $lapak['terisiDetail']->map(fn (Lapak $item): array => [
                'Lapak '.$item->nomor,
                $item->nama_pengisi ?? '-',
            ])->all(),
            [1.2, 3],
        );
    }

    /**
     * @param  array<string, mixed>  $hari
     */
    private function bagianJackpot(WordDocument $doc, array $hari): void
    {
        $doc->heading('4. Jackpot', 2)
            ->table(['Kolam', 'Nominal jackpot saat ini'], [
                ['Kolam Lele', $this->rupiah($hari['jackpot']['lele'])],
                ['Kolam Galatama', $this->rupiah($hari['jackpot']['galatama'])],
            ], [1.4, 2.2]);
    }

    /**
     * @param  Collection<int, GalatamaTangkapan>  $juara
     */
    private function daftarJuara(Collection $juara): string
    {
        if ($juara->isEmpty()) {
            return 'belum ada tangkapan';
        }

        return $juara
            ->map(fn (GalatamaTangkapan $tangkapan, int $index): string => ($index + 1).'. '
                .$tangkapan->nama_peserta.' ('.$this->kilogram($tangkapan->berat).', '.$tangkapan->sesi->label().')')
            ->implode(' | ');
    }

    private function kilogram(float $berat): string
    {
        return number_format($berat, 2, ',', '.').' kg';
    }

    private function rupiah(float $nominal): string
    {
        return 'Rp'.number_format($nominal, 0, ',', '.');
    }
}
