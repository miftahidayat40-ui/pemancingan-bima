<div class="score-head">
    <div>
        <span class="eyebrow">Keseluruhan</span>
        <h2>Juara Terberat 1 &amp; 2</h2>
    </div>
    <span class="score-total">{{ $totalTangkapan }} tangkapan tercatat</span>
</div>

<div class="umpan-rule">
    <span>Umpan wajib galatama</span>
    <strong>{{ $umpanWajib->label() }}</strong>
</div>

<div class="umpan-rule jackpot-rule">
    <span>Jackpot Kolam Galatama</span>
    <strong>Rp{{ number_format($jackpotGalatama, 0, ',', '.') }}</strong>
</div>

<div class="podium">
    @forelse ($juaraOverall as $index => $tangkapan)
        <article class="podium-card peringkat-{{ $index + 1 }}">
            <span class="podium-rank">Juara {{ $index + 1 }}</span>
            <strong class="podium-name">{{ $tangkapan->nama_peserta }}</strong>
            <span class="podium-weight">{{ number_format($tangkapan->berat, 2, ',', '.') }} kg</span>
            <small>{{ $tangkapan->sesi->label() }} &middot; {{ $tangkapan->created_at->format('H:i') }} WIB &middot; Umpan {{ $umpanWajib->label() }}</small>
        </article>
    @empty
        <p class="score-empty">Belum ada tangkapan. Peringkat akan muncul saat panitia mencatat ikan pertama.</p>
    @endforelse
</div>

<div class="session-grid">
    @foreach ($sesiOptions as $sesi)
        @php
            $juara = $juaraSesi[$sesi->value] ?? null;
            $pertama = $beratPertama[$sesi->value] ?? null;
        @endphp
        <article class="session-card">
            <div class="session-head">
                <h3>{{ $sesi->label() }}</h3>
                <span class="session-tag">Juara 1</span>
            </div>

            @if ($juara)
                <div class="session-champion">
                    <strong>{{ $juara->nama_peserta }}</strong>
                    <span>{{ number_format($juara->berat, 2, ',', '.') }} kg</span>
                </div>
            @else
                <p class="score-empty">Belum ada juara di sesi ini.</p>
            @endif

            <div class="session-first">
                <small>Berat pertama sesi ini</small>
                @if ($pertama)
                    <span>{{ number_format($pertama->berat, 2, ',', '.') }} kg <em>&mdash; {{ $pertama->nama_peserta }}</em></span>
                @else
                    <span>&mdash;</span>
                @endif
            </div>
        </article>
    @endforeach
</div>

<p class="score-note">Diperbarui otomatis setiap 5 detik &middot; Juara 1 dan 2 dihitung dari seluruh sesi.</p>
