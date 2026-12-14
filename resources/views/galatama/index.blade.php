@extends('layouts.app')

@section('title', 'Live Galatama - '.config('pemancingan.nama'))

@section('content')
    <header class="lapak-hero galatama-hero">
        <div class="wrap">
            <span class="live-pill"><i></i> Live update</span>
            <h1>Galatama Terberat</h1>
            <p>Juara 1 dan 2 dari seluruh sesi, plus juara 1 dan berat pertama di masing-masing sesi. Skor diperbarui otomatis oleh panitia.</p>
        </div>
    </header>

    <section class="galatama-section">
        <div class="wrap" id="galatama-scoreboard">
            @include('galatama.partials.scoreboard')
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            const container = document.getElementById('galatama-scoreboard');
            if (! container) {
                return;
            }

            const refresh = async () => {
                try {
                    const response = await fetch("{{ route('galatama.live') }}", {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        cache: 'no-store',
                    });

                    if (response.ok) {
                        container.innerHTML = await response.text();
                    }
                } catch (error) {
                    console.warn('Gagal memperbarui skor galatama.', error);
                }
            };

            setInterval(refresh, 5000);
        })();
    </script>
@endpush
