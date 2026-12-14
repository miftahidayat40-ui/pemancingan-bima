@extends('admin.layouts.app')

@section('title', 'Jackpot Kolam - Kolam Pemancingan Bima')

@section('admin-content')
    <div class="page-head">
        <h1>Jackpot Kolam</h1>
        <a class="btn btn-secondary" href="{{ route('home') }}" target="_blank" rel="noopener">Lihat beranda</a>
    </div>

    <p class="jackpot-intro">Atur nominal jackpot masing-masing kolam. Perubahan langsung tampil di beranda dan halaman live galatama.</p>

    <div class="panel">
        <form method="POST" action="{{ route('admin.jackpot.update') }}" class="jackpot-form">
            @csrf
            @method('PUT')

            @foreach ($kolamOptions as $kolam)
                @php
                    $nominalSaatIni = $jackpots->get($kolam->value)?->nominal ?? 0;
                @endphp
                <label class="jackpot-field">
                    <span>{{ $kolam->label() }}</span>
                    <span class="jackpot-input">
                        <em>Rp</em>
                        <input type="number" name="nominal[{{ $kolam->value }}]"
                            value="{{ old("nominal.{$kolam->value}", $nominalSaatIni) }}" min="0" step="0.01" required>
                    </span>
                    @error("nominal.{$kolam->value}")<span class="err">{{ $message }}</span>@enderror
                </label>
            @endforeach

            <button class="btn" type="submit">Simpan Jackpot</button>
        </form>
    </div>
@endsection
