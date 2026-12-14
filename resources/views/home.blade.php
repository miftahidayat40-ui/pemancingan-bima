@extends('layouts.app')

@section('title', config('pemancingan.nama'))

@section('content')
    <header class="hero">
        <div class="wrap hero-layout">
            <div class="hero-copy">
                <p class="eyebrow">Pemancingan keluarga di Palembang</p>
                <h1>Rehat sejenak, rasakan sensasi strike.</h1>
                <p>Dua pilihan suasana: santai di Kolam Lele atau ikut keseruan sesi Galatama.</p>
                <div class="hero-actions">
                    <a class="btn" href="#harga">Lihat pilihan kolam</a>
                    <a class="btn btn-quiet" href="#jadwal">Cek jam buka</a>
                </div>
                <p class="hero-address">{{ config('pemancingan.alamat') }}</p>
            </div>
            <aside class="hero-card" aria-label="Pilihan kolam">
                <span class="hero-card-label">Dua pilihan kolam</span>
                @foreach ($kolam as $k)
                    <div class="hero-pond">
                        <span class="hero-pond-number">0{{ $loop->iteration }}</span>
                        <div>
                            <strong>{{ $k['nama'] }}</strong>
                            <span>{{ $k['ikan'] }}</span>
                        </div>
                    </div>
                @endforeach
                <a href="#jadwal">Lihat jadwal operasional <span aria-hidden="true">&rarr;</span></a>
            </aside>
        </div>
    </header>

    <section class="harga" id="harga">
        <div class="wrap">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Cari suasana mancingmu</p>
                    <h2>Pilih kolam</h2>
                </div>
                <p class="sub">Pilih kolam harian untuk bersantai atau rasakan serunya Galatama.</p>
            </div>
            <div class="pond-grid">
                @foreach ($kolam as $k)
                    <article class="pond-card">
                        <div class="pond-card-top">
                            <span class="pond-type">{{ $k['ikan'] }}</span>
                            <span class="pond-number">0{{ $loop->iteration }}</span>
                        </div>
                        <h3>{{ $k['nama'] }}</h3>
                        <p class="pond-description">{{ $k['catatan'] }}</p>
                        <div class="pond-prices">
                            <div class="pond-price">
                                <span>Harga utama</span>
                                <strong>Rp{{ number_format($k['harga'], 0, ',', '.') }}</strong>
                                @isset($k['satuan'])
                                    <small>{{ $k['satuan'] }}</small>
                                @endisset
                            </div>
                            @isset($k['harga_dua_pancing'])
                                <div class="pond-price pond-price-secondary">
                                    <span>Paket 2 pancing</span>
                                    <strong>Rp{{ number_format($k['harga_dua_pancing'], 0, ',', '.') }}</strong>
                                </div>
                            @endisset
                        </div>
                        <div class="pond-jackpot">
                            <span>Jackpot kolam</span>
                            <strong>Rp{{ number_format($jackpots->get($k['jenis'])?->nominal ?? 0, 0, ',', '.') }}</strong>
                        </div>
                        <a class="pond-link" href="#reservasi">Reservasi kolam <span aria-hidden="true">&rarr;</span></a>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="schedule" id="jadwal">
        <div class="wrap">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Rencanakan kunjunganmu</p>
                    <h2>Jam buka</h2>
                </div>
                <p class="sub">Setiap kolam memiliki jadwal operasionalnya sendiri.</p>
            </div>
            <div class="schedule-grid">
                <article class="schedule-card">
                    <span class="schedule-tag">Kolam Lele</span>
                    <h3>Lele</h3>
                    <p>{{ config('pemancingan.jam_buka_lele') }}</p>
                </article>
                <article class="schedule-card schedule-card-dark">
                    <span class="schedule-tag">Kolam Galatama</span>
                    <h3>Patin</h3>
                    <p>{{ config('pemancingan.jam_buka_galatama') }}</p>
                </article>
            </div>

            <div class="umpan-rule home-umpan-rule">
                <span>Pengingat khusus galatama</span>
                <strong>Umpan wajib: {{ $umpanGalatama->label() }}</strong>
            </div>
        </div>
    </section>

    <section class="amenities" id="fasilitas">
        <div class="wrap amenities-layout">
            <div>
                <p class="eyebrow">Nyaman dari awal sampai pulang</p>
                <h2>Fasilitas</h2>
                <p class="sub">Semua yang dibutuhkan supaya betah menikmati waktu di kolam.</p>
                <ul class="fas">
                    @foreach ($fasilitas as $f)
                        <li>{{ $f }}</li>
                    @endforeach
                </ul>
            </div>
            <aside class="location-card">
                <span class="location-icon" aria-hidden="true">B</span>
                <p class="eyebrow">Temukan kami</p>
                <h3>{{ config('pemancingan.nama') }}</h3>
                <p>{{ config('pemancingan.alamat') }}</p>
                <div class="location-links">
                    <a href="{{ config('pemancingan.whatsapp_url') }}">WhatsApp {{ config('pemancingan.whatsapp') }} <span aria-hidden="true">&rarr;</span></a>
                    <a href="{{ config('pemancingan.maps_url') }}" target="_blank" rel="noopener">Buka di Google Maps <span aria-hidden="true">&rarr;</span></a>
                </div>
            </aside>
        </div>
    </section>

    <section class="form" id="reservasi">
        <div class="wrap form-layout">
            <div class="form-intro">
                <p class="eyebrow">Siapkan sesi mancingmu</p>
                <h2>Reservasi tempat</h2>
                <p>Isi formulir, kami akan mengonfirmasi reservasi melalui WhatsApp.</p>
            </div>
            <div class="form-panel">
                @if (session('sukses'))
                    <div class="ok" role="status">{{ session('sukses') }}</div>
                @endif

                <form method="POST" action="{{ route('reservasi.store') }}">
                    @csrf

                    <label>
                        Nama
                        <input name="nama" value="{{ old('nama') }}" required autocomplete="name">
                        @error('nama')<span class="err">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        No. WhatsApp
                        <input name="whatsapp" value="{{ old('whatsapp') }}" inputmode="tel" autocomplete="tel" required>
                        @error('whatsapp')<span class="err">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        Kolam
                        <select name="kolam" id="kolam-reservasi" required>
                            @foreach ($kolam as $k)
                                <option value="{{ $k['nama'] }}" @selected(old('kolam') == $k['nama'])>{{ $k['nama'] }}</option>
                            @endforeach
                        </select>
                        @error('kolam')<span class="err">{{ $message }}</span>@enderror
                    </label>

                    <label>
                        Tanggal
                        <input type="date" name="tanggal" id="tanggal-reservasi" value="{{ old('tanggal') }}" min="{{ now()->toDateString() }}" required>
                        @error('tanggal')<span class="err">{{ $message }}</span>@enderror
                        <span class="err" id="tanggal-terisi-error" hidden>Tanggal ini sudah dibooking dan diterima untuk kolam yang dipilih. Silakan pilih tanggal lain.</span>
                        <small class="field-hint">Tanggal yang sudah disetujui untuk kolam terpilih tidak tersedia.</small>
                    </label>

                    <label class="full">
                        Jumlah pemancing
                        <input type="number" name="jumlah" value="{{ old('jumlah', 1) }}" min="1" max="50" required>
                        @error('jumlah')<span class="err">{{ $message }}</span>@enderror
                    </label>

                    <div class="full"><button class="btn" type="submit">Kirim reservasi</button></div>
                </form>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            const kolam = document.getElementById('kolam-reservasi');
            const tanggal = document.getElementById('tanggal-reservasi');
            const error = document.getElementById('tanggal-terisi-error');
            const form = kolam ? kolam.closest('form') : null;
            const tombol = form ? form.querySelector('button[type="submit"]') : null;

            if (! kolam || ! tanggal || ! form || ! tombol) {
                return;
            }

            const pesan = 'Tanggal ini sudah dibooking dan diterima untuk kolam yang dipilih. Silakan pilih tanggal lain.';
            let tanggalTerisi = [];

            const periksa = () => {
                const bentrok = tanggal.value !== '' && tanggalTerisi.includes(tanggal.value);

                if (error) {
                    error.hidden = ! bentrok;
                }

                tombol.disabled = bentrok;
                tanggal.setCustomValidity(bentrok ? pesan : '');
            };

            const muatTanggalTerisi = async () => {
                tanggalTerisi = [];

                if (kolam.value !== '') {
                    try {
                        const url = "{{ route('reservasi.booked-dates') }}" + '?kolam=' + encodeURIComponent(kolam.value);
                        const response = await fetch(url, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            cache: 'no-store',
                        });

                        if (response.ok) {
                            const data = await response.json();
                            tanggalTerisi = Array.isArray(data.tanggal) ? data.tanggal : [];
                        }
                    } catch (e) {
                        tanggalTerisi = [];
                    }
                }

                periksa();
            };

            kolam.addEventListener('change', muatTanggalTerisi);
            tanggal.addEventListener('change', periksa);
            muatTanggalTerisi();
        })();
    </script>
@endpush
