@extends('layouts.app')

@section('title', 'Periode ' . $periode->tahun)

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $ringkasan['nama'] }}</h1>
        <p>
            @if($isAktif)
                Periode aktif — data periode ini yang tampil di semua halaman.
            @else
                Arsip (read-only) — data periode ini tersimpan apa adanya; untuk mengubahnya, aktifkan dulu periode ini dari halaman Riwayat.
            @endif
        </p>
    </div>
</div>

{{-- Kartu KPI periode ini --}}
<div class="kpi-row" aria-label="Indikator periode">
    <div class="kpi-card">
        <p class="kpi-label">Total UMKM dinilai</p>
        <p class="kpi-value">{{ $ringkasan['jumlah_umkm'] }}</p>
        <p class="kpi-sub">pendaftar periode {{ $periode->tahun }}</p>
    </div>
    <div class="kpi-card primary">
        <p class="kpi-label">Rata-rata skor SAW</p>
        <p class="kpi-value">{{ number_format($ringkasan['rata_saw'], 4, ',', '.') }}</p>
        <p class="kpi-sub">Ambang layak 0,70</p>
    </div>
    <div class="kpi-card primary">
        <p class="kpi-label">UMKM layak dibina</p>
        <p class="kpi-value">{{ $ringkasan['layak'] }}</p>
        <p class="kpi-sub">dari {{ $ringkasan['jumlah_umkm'] }} UMKM (skor SAW ≥ 0,70)</p>
    </div>
    <div class="kpi-card">
        <p class="kpi-label">Peringkat 1</p>
        <p class="kpi-value">{{ number_format($ringkasan['rank1_skor'], 4, ',', '.') }}</p>
        <p class="kpi-sub">{{ $ringkasan['rank1_kode'] }} {{ $ringkasan['rank1_nama'] }}</p>
    </div>
</div>

<div class="card">
    <h2>Bobot AHP periode {{ $periode->tahun }}</h2>
    <p class="sub">Bobot hasil hitung AHP periode ini (CR {{ $ringkasan['cr'] !== null ? number_format($ringkasan['cr'], 4, ',', '.') : '-' }}).</p>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th>Kode</th><th>Kriteria</th><th class="num">Bobot</th></tr></thead>
            <tbody>
                @foreach($bobot as $b)
                    <tr>
                        <td class="kode">{{ $b['kode'] }}</td>
                        <td>{{ $b['nama'] }}</td>
                        <td class="num">{{ number_format($b['bobot'], 4, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2>Ranking SAW periode {{ $periode->tahun }}</h2>
    <p class="sub">Seluruh UMKM periode ini, diurutkan dari skor SAW tertinggi. Status Layak untuk skor 0,70 ke atas.</p>
    <div class="table-wrap table-scroll">
        <table class="table">
            <thead><tr><th>Peringkat</th><th>Kode</th><th>Nama</th><th>Jenis</th><th class="num">Skor</th><th>Status</th></tr></thead>
            <tbody>
                @foreach($ranking as $row)
                    <tr>
                        <td>{{ $row['peringkat'] }}</td>
                        <td class="code">{{ $row['kode'] }}</td>
                        <td>{{ $row['nama'] }}</td>
                        <td>{{ $row['jenis_usaha'] }}</td>
                        <td class="num score">{{ number_format($row['skor'], 4, ',', '.') }}</td>
                        <td>@if($row['layak'])<span class="status"><span class="dot dot-green"></span>Layak</span>@else<span class="status"><span class="dot dot-neutral"></span>Perlu pembinaan</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="btnrow">
        <a class="btn" href="{{ route('periode.index') }}">Kembali ke Riwayat Periode</a>
    </div>
</div>
@endsection
