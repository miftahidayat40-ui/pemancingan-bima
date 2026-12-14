<?php

namespace Tests\Feature;

use App\GalatamaSesi;
use App\Models\GalatamaTangkapan;
use App\Models\Reservasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;
use ZipArchive;

class AdminLaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_page(): void
    {
        $this->get(route('admin.laporan.index'))->assertRedirect(route('login'));
        $this->get(route('admin.laporan.word'))->assertRedirect(route('login'));
    }

    public function test_admin_can_view_daily_report_page(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));

        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Satu,
            'nama_peserta' => 'Budi',
            'berat' => 12.34,
        ]);
        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Dua,
            'nama_peserta' => 'Siti',
            'berat' => 15.5,
        ]);
        Reservasi::factory()->diterima()->create([
            'nama' => 'Andi',
            'tanggal' => '2026-12-14',
            'jumlah' => 3,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee('Laporan Harian')
            ->assertSee('Senin, 14 Desember 2026')
            ->assertSee('Budi · 12,34 kg')
            ->assertSee('Siti · 15,50 kg')
            ->assertSee('Pemancing diterima');
    }

    public function test_admin_can_download_word_report_for_all_dates(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));

        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Satu,
            'nama_peserta' => 'Budi & Siti',
            'berat' => 12.34,
        ]);
        Reservasi::factory()->diterima()->create([
            'nama' => 'Andi',
            'tanggal' => '2026-12-14',
            'jumlah' => 3,
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.laporan.word'));

        $response->assertOk();
        $this->assertSame(
            'attachment; filename="Laporan-Harian-Kolam-Pemancingan-Bima-semua-tanggal.docx"',
            $response->headers->get('content-disposition'),
        );
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            $response->headers->get('content-type'),
        );

        $xml = $this->documentXml($response->getContent());

        $this->assertStringContainsString('Laporan Harian Kolam Pemancingan Bima', $xml);
        $this->assertStringContainsString('Senin, 14 Desember 2026', $xml);
        $this->assertStringContainsString('Budi &amp; Siti', $xml);
        $this->assertStringContainsString('12,34', $xml);
        $this->assertStringContainsString('Andi', $xml);
        $this->assertStringContainsString('Kolam Lele', $xml);
        $this->assertStringContainsString('Kiki Riri', $xml);
    }

    public function test_word_report_only_includes_dates_inside_the_selected_range(): void
    {
        Reservasi::factory()->create(['nama' => 'Awal Rentang', 'tanggal' => '2026-12-10']);
        Reservasi::factory()->create(['nama' => 'Tengah Rentang', 'tanggal' => '2026-12-20']);
        Reservasi::factory()->create(['nama' => 'Akhir Rentang', 'tanggal' => '2026-12-30']);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.laporan.word', ['dari' => '2026-12-15', 'sampai' => '2026-12-25']));

        $response->assertOk();
        $this->assertStringContainsString(
            'filename="Laporan-Harian-Kolam-Pemancingan-Bima-2026-12-15-sampai-2026-12-25.docx"',
            $response->headers->get('content-disposition'),
        );

        $xml = $this->documentXml($response->getContent());

        $this->assertStringContainsString('Tengah Rentang', $xml);
        $this->assertStringNotContainsString('Awal Rentang', $xml);
        $this->assertStringNotContainsString('Akhir Rentang', $xml);
    }

    public function test_word_report_keeps_catches_on_their_own_day(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));

        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Satu,
            'nama_peserta' => 'Peserta Hari Ini',
            'berat' => 8.5,
        ]);

        $this->travelTo(Carbon::parse('2026-12-16 10:00:00'));

        GalatamaTangkapan::query()->create([
            'sesi' => GalatamaSesi::Dua,
            'nama_peserta' => 'Peserta Dua Hari Lagi',
            'berat' => 9.5,
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.laporan.word', ['dari' => '2026-12-14', 'sampai' => '2026-12-14']));

        $xml = $this->documentXml($response->getContent());

        $this->assertStringContainsString('Peserta Hari Ini', $xml);
        $this->assertStringNotContainsString('Peserta Dua Hari Lagi', $xml);
    }

    public function test_end_date_before_start_date_is_rejected(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.laporan.index', ['dari' => '2026-12-20', 'sampai' => '2026-12-10']));

        $response->assertSessionHasErrors([
            'sampai' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);
    }

    public function test_invalid_date_format_is_rejected(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.laporan.index', ['dari' => '14-12-2026']));

        $response->assertSessionHasErrors([
            'dari' => 'Tanggal awal tidak valid.',
        ]);
    }

    private function documentXml(string $isi): string
    {
        $berkas = tempnam(sys_get_temp_dir(), 'docx');

        file_put_contents($berkas, $isi);

        $zip = new ZipArchive;
        $zip->open($berkas);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        unlink($berkas);

        return (string) $xml;
    }
}
