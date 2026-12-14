@extends('admin.layouts.app')

@section('title', 'Live Galatama - Kolam Pemancingan Bima')

@section('admin-content')
    <div class="page-head">
        <h1>Live Galatama</h1>
        <a class="btn btn-secondary" href="{{ route('galatama.index') }}" target="_blank" rel="noopener">Lihat halaman live</a>
    </div>

    <div class="cards" style="grid-template-columns: repeat(2, 1fr)">
        <div class="card"><small>Total tangkapan tercatat</small><strong>{{ $totalTangkapan }}</strong></div>
        <div class="card"><small>Sesi aktif</small><strong>2</strong></div>
    </div>

    <div class="panel guncang-panel">
        <p class="umpan-note">Khusus galatama, umpan wajib menggunakan <strong>{{ $umpanWajib->label() }}</strong>.</p>

        <form method="POST" action="{{ route('admin.galatama.store') }}" class="galatama-form">
            @csrf
            <input type="hidden" name="umpan" value="{{ $umpanWajib->value }}">
            @error('umpan')<span class="err">{{ $message }}</span>@enderror
            <label class="mode-label">
                Sesi
                <select name="sesi">
                    @foreach ($sesiOptions as $sesi)
                        <option value="{{ $sesi->value }}" @selected(old('sesi', 1) == $sesi->value)>{{ $sesi->label() }}</option>
                    @endforeach
                </select>
                @error('sesi')<span class="err">{{ $message }}</span>@enderror
            </label>

            <label>
                Nama peserta
                <input type="text" name="nama_peserta" value="{{ old('nama_peserta') }}" placeholder="Contoh: Budi" required>
                @error('nama_peserta')<span class="err">{{ $message }}</span>@enderror
            </label>

            <label class="berat-label">
                Berat ikan (kg)
                <input type="number" name="berat" value="{{ old('berat') }}" step="0.01" min="0.01" max="999999.99" placeholder="0,00" required>
                @error('berat')<span class="err">{{ $message }}</span>@enderror
            </label>

            <button class="btn" type="submit">Catat Tangkapan</button>
        </form>

        <form method="POST" action="{{ route('admin.galatama.reset') }}"
            onsubmit="return confirm('Reset seluruh galatama? Semua tangkapan akan dihapus dan permainan baru dimulai.')" class="reset-form">
            @csrf
            <button class="btn btn-danger" type="submit">Reset Galatama</button>
        </form>
    </div>

    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>Sesi</th>
                    <th>Peserta</th>
                    <th>Berat</th>
                    <th>Umpan</th>
                    <th>Waktu</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tangkapans as $tangkapan)
                    <tr>
                        <td>{{ $tangkapan->sesi->label() }}</td>
                        <td><strong>{{ $tangkapan->nama_peserta }}</strong></td>
                        <td>{{ number_format($tangkapan->berat, 2, ',', '.') }} kg</td>
                        <td>{{ $tangkapan->umpan->label() }}</td>
                        <td>{{ $tangkapan->created_at->format('d/m H:i') }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.galatama.destroy', $tangkapan) }}"
                                onsubmit="return confirm('Hapus tangkapan {{ $tangkapan->nama_peserta }}?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">Belum ada tangkapan yang dicatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
