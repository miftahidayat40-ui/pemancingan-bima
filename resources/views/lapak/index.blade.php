@extends('layouts.app')

@section('title', 'Guncang 40 Lapak - '.config('pemancingan.nama'))

@section('content')
    <header class="lapak-hero">
        <div class="wrap">
            <h1>Guncang 40 Lapak</h1>
            <p>Pantau ketersediaan 40 lapak acara. Pilih nomor lapak favoritmu sebelum habis.</p>
            <div class="lapak-stats">
                <span><strong>{{ $lapaks->count() }}</strong> total lapak</span>
                <span><strong>{{ $tersedia }}</strong> tersedia</span>
                <span><strong>{{ $terisi }}</strong> terisi</span>
            </div>
        </div>
    </header>

    <section class="lapak-section">
        <div class="wrap">
            <h2>Daftar lapak</h2>
            <p class="sub">Nomor lapak 1 sampai 40. Status diperbarui oleh panitia.</p>

            <div class="lapak-grid">
                @foreach ($lapaks as $lapak)
                    <div class="lapak {{ $lapak->status->value }}">
                        <strong>Lapak {{ $lapak->nomor }}</strong>
                        <span>{{ $lapak->status->label() }}</span>
                        @if ($lapak->nama_pengisi)
                            <small class="lapak-pengisi">{{ $lapak->nama_pengisi }}</small>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
