@extends('admin.layouts.app')

@section('title', 'Kelola 40 Lapak - Kolam Pemancingan Bima')

@section('admin-content')
    <h1>Kelola 40 Lapak</h1>

    <div class="cards" style="grid-template-columns: repeat(2, 1fr)">
        <div class="card"><small>Lapak tersedia</small><strong>{{ $tersedia }}</strong></div>
        <div class="card"><small>Lapak terisi</small><strong>{{ $terisi }}</strong></div>
    </div>

    <div class="panel guncang-panel">
        <div class="guncang-actions">
            <form method="POST" action="{{ route('admin.lapak.guncang') }}" class="guncang-form">
                @csrf
                <label class="mode-label">
                    Mode guncang
                    <select name="mode">
                        <option value="acak" @selected(old('mode', 'acak') === 'acak')>Acak</option>
                        <option value="genap" @selected(old('mode') === 'genap')>Genap</option>
                        <option value="ganjil" @selected(old('mode') === 'ganjil')>Ganjil</option>
                    </select>
                    @error('mode')<span class="err">{{ $message }}</span>@enderror
                </label>

                <label>
                    Nama pengisi lapak (satu nama per baris)
                    <textarea name="nama" rows="4" placeholder="Budi&#10;Siti&#10;Andi" required>{{ old('nama') }}</textarea>
                    @error('nama')<span class="err">{{ $message }}</span>@enderror
                </label>
                <button class="btn" type="submit">Guncang Semua 🎲</button>
            </form>

            <form method="POST" action="{{ route('admin.lapak.reset') }}"
                onsubmit="return confirm('Reset semua lapak menjadi tersedia? Nama pengisi akan dihapus.')">
                @csrf
                <button class="btn btn-danger" type="submit">Reset Semua</button>
            </form>
        </div>
    </div>

    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Status</th>
                    <th>Pengisi</th>
                    <th>Ubah status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lapaks as $lapak)
                    <tr>
                        <td><strong>Lapak {{ $lapak->nomor }}</strong></td>
                        <td>
                            <span class="badge {{ $lapak->status->value }}">{{ $lapak->status->label() }}</span>
                        </td>
                        <td>{{ $lapak->nama_pengisi ?? '—' }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.lapak.update', $lapak) }}">
                                @csrf
                                @method('PATCH')
                                <div class="row-form">
                                    <select name="status" aria-label="Status lapak {{ $lapak->nomor }}">
                                        @foreach ($statusOptions as $status)
                                            <option value="{{ $status->value }}" @selected($lapak->status === $status)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-secondary" type="submit">Simpan</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
