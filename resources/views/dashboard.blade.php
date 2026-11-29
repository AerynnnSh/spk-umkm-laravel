@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $totalUmkm = $kpi['total_umkm'] ?? count($ranking ?? []);
    $rataSaw = $kpi['rata_saw'] ?? 0;
    $layak = $kpi['layak'] ?? 0;
    $dominan = $kpi['bobot_dominan'] ?? ['nama' => '-', 'nilai' => 0];
    $top3List = $top3 ?? array_slice($ranking ?? [], 0, 3);
    $top5List = $top5 ?? array_slice($ranking ?? [], 0, 5);
    $cr = $hero['cr'] ?? 0.0335;
@endphp

{{-- Kartu KPI (Space: kartu 2 dan 3 primary) --}}
<div class="kpi-row" aria-label="Indikator utama">
    <div class="kpi-card">
        <p class="kpi-label">Total UMKM dinilai</p>
        <p class="kpi-value">{{ $totalUmkm }}</p>
        <p class="kpi-sub">pendaftar binaan Rumah BUMN</p>
    </div>
    <div class="kpi-card primary">
        <p class="kpi-label">Rata-rata skor SAW</p>
        <p class="kpi-value">{{ number_format($rataSaw, 4, ',', '.') }}</p>
        <p class="kpi-sub">Bandingkan dengan ambang layak 0,70 di kartu sebelahnya</p>
    </div>
    <div class="kpi-card primary">
        <p class="kpi-label">UMKM layak dibina</p>
        <p class="kpi-value">{{ $layak }}</p>
        <p class="kpi-sub">dari 60 UMKM (skor SAW ≥ 0,70)</p>
    </div>
    <div class="kpi-card">
        <p class="kpi-label">Bobot kriteria dominan</p>
        <p class="kpi-value">{{ number_format($dominan['nilai'], 4, ',', '.') }}</p>
        <p class="kpi-sub">{{ $dominan['nama'] }}</p>
    </div>
</div>

{{-- Top 3 (Space: <button class="top3-item">; di Laravel tautan ke
     halaman rincian UMKM karena detail inline ada di Perhitungan) --}}
<div class="top3" aria-label="Tiga UMKM peringkat teratas">
    @foreach($top3List as $i => $item)
        <a class="top3-item{{ ($item['peringkat'] ?? $i + 1) === 1 ? ' first' : '' }}" href="{{ route('alternatif.show', $item['id']) }}">
            <span class="top3-rank"><span class="rn">Peringkat {{ $item['peringkat'] ?? $i + 1 }}</span><span class="sc">{{ number_format($item['skor'], 4, ',', '.') }}</span></span>
            <span class="top3-name"><span class="kode">{{ $item['kode'] }}</span> {{ $item['nama'] }}</span>
            <span class="top3-meta">{{ ucfirst(strtolower($item['jenis_usaha'])) }} · skor akhir SAW, klik untuk rincian</span>
            <span class="top3-track" aria-hidden="true"><span class="top3-fill" style="--w: {{ number_format(max(0, min(100, $item['skor'] * 100)), 1, '.', '') }}%; --i: {{ $i }};"></span></span>
        </a>
    @endforeach
</div>

{{-- Ringkasan kasus (teks STATIS, ikut Space) --}}
<div class="card">
    <h2>Ringkasan kasus</h2>
    <p class="sub">Rumah BUMN menerima banyak pendaftar UMKM binaan. Agar urutan pembinaan tidak dipilih secara manual, {{ $totalUmkm }} pendaftar terbaru dinilai dengan {{ count($kriterias ?? []) }} kriteria, lalu diperingkat dengan SAW.</p>
    <ol class="steps">
        <li><span class="t">Data alternatif.</span> <span class="d">{{ $totalUmkm }} UMKM beserta data mentahnya dari formulir pendaftaran.</span></li>
        <li><span class="t">Matriks keputusan.</span> <span class="d">Data mentah diubah menjadi nilai C1 sampai C5 sesuai skala penilaian.</span></li>
        <li><span class="t">Bobot kriteria.</span> <span class="d">Bobot dari AHP (CR {{ number_format($cr, 4, ',', '.') }}).</span></li>
        <li><span class="t">Normalisasi.</span> <span class="d">R = nilai dibagi nilai maksimum tiap kriteria (semua benefit).</span></li>
        <li><span class="t">Skor dan ranking.</span> <span class="d">V = jumlah dari (R × bobot), diurutkan dari skor tertinggi.</span></li>
    </ol>
    <div class="btnrow">
        <a class="btn primary" href="{{ route('ranking.index') }}">Lihat ranking akhir</a>
        <a class="btn amber" href="{{ route('matriks.index') }}">Atur bobot kriteria</a>
    </div>
</div>

{{-- 5 kriteria penilaian --}}
<div class="card">
    <h3>{{ count($kriterias ?? []) }} kriteria penilaian</h3>
    <p class="sub">Semua kriteria berjenis Benefit, makin besar nilainya makin baik. Skala lengkap dan alasannya ada di bagian Kriteria.</p>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th>Kode</th><th>Kriteria</th><th>Jenis</th><th class="num">Maksimum data</th><th class="num">Bobot aktif</th></tr></thead>
            <tbody>
                @foreach($kriterias as $j => $k)
                    <tr>
                        <td class="kode">{{ $k->kode }}</td>
                        <td class="nm">{{ $k->nama }}</td>
                        <td>{{ ucfirst($k->jenis) }}</td>
                        <td class="num">{{ $maks[$j] ?? 0 }}</td>
                        <td class="num">{{ number_format((float) $k->bobot, 4, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Komposisi UMKM --}}
<div class="card">
    <h3>Komposisi {{ $totalUmkm }} UMKM</h3>
    <p class="sub">Berdasarkan jenis usaha pada data pendaftaran.</p>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th>Jenis usaha</th><th class="num">Jumlah UMKM</th></tr></thead>
            <tbody>
                @foreach($komposisi as $jenis => $jumlah)
                    <tr>
                        <td>{{ ucfirst(strtolower($jenis)) }}</td>
                        <td class="num">{{ $jumlah }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Top 5 prioritas --}}
<div class="card">
    <h3>Top 5 prioritas saat ini</h3>
    <p class="sub">Dihitung langsung dari bobot yang sedang aktif. Ranking lengkap 1 sampai {{ $totalUmkm }} ada di bagian Ranking.</p>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th class="ctr">Peringkat</th><th>Kode</th><th>Nama UMKM</th><th class="hide-m">Jenis usaha</th><th class="num">Skor akhir (V)</th></tr></thead>
            <tbody>
                @foreach($top5List as $i => $item)
                    <tr{{ ($item['peringkat'] ?? $i + 1) === 1 ? ' class="top1"' : '' }} style="--i: {{ $i }}">
                        <td class="ctr rankno">{{ $item['peringkat'] ?? $i + 1 }}</td>
                        <td class="kode">{{ $item['kode'] }}</td>
                        <td class="nm">{{ $item['nama'] }}</td>
                        <td class="hide-m">{{ strtoupper($item['jenis_usaha']) }}</td>
                        <td class="num"><div class="scorecell"><div class="bartrack" aria-hidden="true"><div class="barfill" style="--w: {{ number_format(max(0, min(100, $item['skor'] * 100)), 1, '.', '') }}%; --i: {{ $i }};"></div></div><span class="score">{{ number_format($item['skor'], 4, ',', '.') }}</span></div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
