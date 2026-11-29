{{-- Hero + spotlight rank-1 (Space: hidup di luar panel tab, tampil di
     semua page). Data dari HeroComposer ($hero). --}}
<section class="hero">
    <div class="hero-copy">
        <h1>Prioritas UMKM binaan</h1>
        <p class="band-meta">Peringkat pembinaan untuk <strong>{{ $hero['totalUmkm'] ?? 60 }} UMKM</strong> pendaftar, dinilai dengan <strong>{{ $hero['jumlahKriteria'] ?? 5 }} kriteria</strong> dan dihitung memakai <strong>AHP + SAW</strong>.</p>
        <div class="band-stats">
            <div class="band-stat"><b data-count="{{ $hero['totalUmkm'] ?? 60 }}" data-decimals="0">{{ $hero['totalUmkm'] ?? 60 }}</b><span>UMKM dinilai</span></div>
            <div class="band-stat"><b data-count="{{ $hero['jumlahKriteria'] ?? 5 }}" data-decimals="0">{{ $hero['jumlahKriteria'] ?? 5 }}</b><span>kriteria penilaian</span></div>
            <div class="band-stat"><b data-count="{{ number_format($hero['rank1Skor'] ?? 0.9269, 4, '.', '') }}" data-decimals="4">{{ number_format($hero['rank1Skor'] ?? 0.9269, 4, ',', '.') }}</b><span>skor SAW tertinggi</span></div>
        </div>
    </div>
    <div class="hero-side">
        <figure class="hero-photo"><img src="{{ asset('images/pasar-umkm-hero.jpg') }}" alt="Suasana pasar UMKM"></figure>
        <div class="spotlight" id="spotlight" aria-label="Peringkat 1 saat ini">
            <div class="spotlight-top">
                <span class="spotlight-label">Peringkat 1 saat ini</span>
                <span class="spotlight-method">Skor akhir SAW</span>
            </div>
            <p class="spotlight-name"><span class="kode">{{ $hero['rank1Kode'] ?? '-' }}</span> {{ $hero['rank1Nama'] ?? '-' }}</p>
            <div class="spotlight-scoreRow">
                <div class="donut" role="img" aria-label="Gauge skor SAW peringkat 1">
                    <svg viewBox="0 0 84 84" aria-hidden="true">
                        <circle class="donut-track" cx="42" cy="42" r="36"></circle>
                        <circle class="donut-arc" cx="42" cy="42" r="36" stroke-dasharray="0 226.2" data-dash="{{ number_format(($hero['rank1Skor'] ?? 0) * 226.2, 1, '.', '') }} 226.2"></circle>
                    </svg>
                    <span class="donut-pct">{{ number_format($hero['rank1Persen'] ?? 0, 1, ',', '.') }}%</span>
                </div>
                <span class="spotlight-score">{{ number_format($hero['rank1Skor'] ?? 0, 4, ',', '.') }}</span>
                <span class="spotlight-scoreLabel">skor tertinggi<br>dari {{ $hero['totalUmkm'] ?? 60 }} UMKM</span>
            </div>
            <button class="spot-toggle" id="spotlight-toggle" type="button" aria-expanded="false" aria-controls="spotDetail">
                <span>Rincian skor per kriteria</span>
                <svg class="chev" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M4 6l4 4 4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <div class="spot-detail" id="spotDetail">
                <div class="spot-detail-in">
                    <div class="spot-rows">
                        @foreach($hero['kontribusi'] as $row)
                            <div class="spot-row">
                                <span class="sk"><b>{{ $row['kode'] }}</b> {{ $row['nama'] }}</span>
                                <span class="spot-track" aria-hidden="true"><span class="spot-fill{{ ($row['kuat'] ?? false) ? ' kuat' : '' }}" style="width: {{ number_format($row['pct'] ?? 0, 1, '.', '') }}%;"></span></span>
                                <span class="sv">{{ number_format($row['ternormalisasi'] ?? 0, 2, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="spot-note"><strong>Kekuatan:</strong> {{ ($hero['spotKuat'] ?? []) !== [] ? implode(', ', $hero['spotKuat']).' mencapai nilai maksimum kriterianya.' : 'tidak ada kriteria yang mencapai nilai maksimum.' }} Paling perlu dibina: <strong>{{ $hero['spotLemah'] ? $hero['spotLemah']['kode'].' '.$hero['spotLemah']['nama'] : '—' }}</strong> (R {{ number_format($hero['spotLemahR'] ?? 0, 2, ',', '.') }}).</p>
                </div>
            </div>
            <p class="sr-only" hidden>Peringkat 1: {{ $hero['rank1Kode'] ?? '-' }} {{ $hero['rank1Nama'] ?? '-' }}, {{ number_format($hero['rank1Skor'] ?? 0, 4, ',', '.') }}</p>
        </div>
    </div>
</section>
