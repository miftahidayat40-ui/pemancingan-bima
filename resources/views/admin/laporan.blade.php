@extends('admin.layouts.app')

@section('title', 'Laporan Harian - Kolam Pemancingan Bima')

@section('admin-content')
    <div class="page-head">
        <h1>Laporan Harian</h1>
    </div>

    <div class="cards">
        <div class="card"><small>Hari dalam laporan</small><strong>{{ $ringkasan['hari'] }}</strong></div>
        <div class="card"><small>Tangkapan galatama</small><strong>{{ $ringkasan['tangkapan'] }}</strong></div>
        <div class="card"><small>Reservasi</small><strong>{{ $ringkasan['reservasi'] }}</strong></div>
        <div class="card"><small>Pemancing diterima</small><strong>{{ $ringkasan['pemancing'] }}</strong></div>
    </div>

    <div class="panel guncang-panel">
        <form method="GET" action="{{ route('admin.laporan.index') }}" class="laporan-form">
            <label>
                Dari tanggal
                <input type="date" name="dari" value="{{ $dari }}">
            </label>

            <label>
                Sampai tanggal
                <input type="date" name="sampai" value="{{ $sampai }}">
            </label>

            <button class="btn btn-secondary" type="submit">Terapkan</button>
            <a class="btn btn-secondary" href="{{ route('admin.laporan.index') }}">Semua tanggal</a>
        </form>
        @error('dari')<span class="err">{{ $message }}</span>@enderror
        @error('sampai')<span class="err">{{ $message }}</span>@enderror

        <form method="GET" action="{{ route('admin.laporan.word') }}" class="laporan-download">
            <input type="hidden" name="dari" value="{{ $dari }}">
            <input type="hidden" name="sampai" value="{{ $sampai }}">
            <button class="btn" type="submit">Unduh Word (.docx)</button>
            <span class="laporan-note">Satu file Word berisi rekap semua tanggal pada rentang ini. Setiap tanggal dimulai dengan bagian Galatama.</span>
        </form>
    </div>

    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Tangkapan Galatama</th>
                    @foreach ($sesiOptions as $sesi)
                        <th>Juara {{ $sesi->label() }}</th>
                    @endforeach
                    <th>Reservasi</th>
                    <th>Pemancing diterima</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($harian as $hari)
                    <tr>
                        <td><strong>{{ $hari['label'] }}</strong></td>
                        <td>{{ $hari['galatama']['total'] }}</td>
                        @foreach ($sesiOptions as $sesi)
                            @php($juara = $hari['galatama']['juaraSesi'][$sesi->value] ?? null)
                            <td>
                                {{ $juara ? $juara->nama_peserta.' · '.number_format($juara->berat, 2, ',', '.').' kg' : '—' }}
                            </td>
                        @endforeach
                        <td>{{ $hari['reservasi']['total'] }}</td>
                        <td>{{ $hari['reservasi']['pemancing'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 4 + count($sesiOptions) }}" class="empty">Tidak ada data pada rentang tanggal ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="laporan-note" style="margin-top: 14px">
        Status 40 lapak dan nominal jackpot di dalam laporan Word mengikuti kondisi terkini saat laporan diunduh.
    </p>
@endsection
