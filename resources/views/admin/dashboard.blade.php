@extends('admin.layouts.app')

@section('title', 'Dashboard Admin - Kolam Pemancingan Bima')

@section('admin-content')
    <h1>Dashboard Reservasi</h1>

    <div class="cards">
        <div class="card"><small>Semua reservasi</small><strong>{{ $counts['semua'] }}</strong></div>
        <div class="card"><small>Menunggu</small><strong>{{ $counts['pending'] }}</strong></div>
        <div class="card"><small>Diterima</small><strong>{{ $counts['diterima'] }}</strong></div>
        <div class="card"><small>Ditolak</small><strong>{{ $counts['ditolak'] }}</strong></div>
    </div>

    <div class="filters">
        <a href="{{ route('admin.dashboard') }}" class="{{ $statusFilter === null ? 'active' : '' }}">Semua</a>
        @foreach ($statusOptions as $value => $label)
            <a href="{{ route('admin.dashboard', ['status' => $value]) }}"
                class="{{ $statusFilter?->value === $value ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>WhatsApp</th>
                    <th>Kolam</th>
                    <th>Tanggal</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reservasis as $reservasi)
                    <tr>
                        <td>#{{ $reservasi->id }}</td>
                        <td>{{ $reservasi->nama }}</td>
                        <td>
                            <a href="{{ $reservasi->whatsappLink() }}" target="_blank" rel="noopener">{{ $reservasi->whatsapp }}</a>
                        </td>
                        <td>{{ $reservasi->kolam }}</td>
                        <td>{{ $reservasi->tanggal->format('d M Y') }}</td>
                        <td>{{ $reservasi->jumlah }}</td>
                        <td>
                            <span class="badge {{ $reservasi->status->value }}">{{ $reservasi->status->label() }}</span>
                        </td>
                        <td>
                            <div class="row-form">
                                <form method="POST" action="{{ route('admin.reservasi.update', $reservasi) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" aria-label="Status reservasi">
                                        @foreach ($statusOptions as $value => $label)
                                            <option value="{{ $value }}" @selected($reservasi->status->value === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-secondary" type="submit">Simpan</button>
                                </form>

                                <form method="POST" action="{{ route('admin.reservasi.destroy', $reservasi) }}"
                                    onsubmit="return confirm('Hapus reservasi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty">Belum ada reservasi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($reservasis->hasPages())
            <div class="pagination">
                @if ($reservasis->onFirstPage())
                    <span class="btn btn-secondary" aria-disabled="true">Sebelumnya</span>
                @else
                    <a class="btn btn-secondary" href="{{ $reservasis->previousPageUrl() }}">Sebelumnya</a>
                @endif

                <span>Halaman {{ $reservasis->currentPage() }} dari {{ $reservasis->lastPage() }}</span>

                @if ($reservasis->hasMorePages())
                    <a class="btn btn-secondary" href="{{ $reservasis->nextPageUrl() }}">Selanjutnya</a>
                @else
                    <span class="btn btn-secondary" aria-disabled="true">Selanjutnya</span>
                @endif
            </div>
        @endif
    </div>
@endsection
