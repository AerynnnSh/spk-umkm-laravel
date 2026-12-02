@extends('layouts.app')

@section('title', 'Prioritas Pembinaan')

@section('content')
<div class="page-head">
    <div>
        <h1>Prioritas Pembinaan</h1>
        <p>{{ count($prioritas) }} UMKM Perlu Pembinaan (skor SAW di bawah {{ number_format($ambang, 2, ',', '.') }}), diurutkan dari skor terendah — yang paling rendah skornya, paling dulu dibina.{{ $periodeAktif ? ' Periode '.$periodeAktif->tahun.'.' : '' }}</p>
    </div>
</div>

<div class="card">
    <h2>Daftar prioritas pembinaan</h2>
    <p class="sub">Nomor prioritas 1 = skor SAW terendah. Kolom "Peringkat SAW" adalah peringkat aslinya di ranking SAW (tidak berubah).</p>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th class="ctr">Prioritas</th><th>Kode</th><th>Nama UMKM</th><th class="hide-m">Jenis</th><th class="num">Skor SAW</th><th class="num">Peringkat SAW</th><th>Status</th><th class="ctr">Detail</th></tr></thead>
            <tbody>
                @forelse($prioritas as $row)
                    <tr>
                        <td class="ctr"><strong>{{ $row['prioritas'] }}</strong></td>
                        <td class="kode">{{ $row['kode'] }}</td>
                        <td class="nm">{{ $row['nama'] }}</td>
                        <td class="hide-m">{{ $row['jenis_usaha'] }}</td>
                        <td class="num">{{ number_format($row['skor'], 4, ',', '.') }}</td>
                        <td class="num">{{ $row['peringkat'] }}</td>
                        <td><span class="status"><span class="dot dot-neutral"></span>Perlu Pembinaan</span></td>
                        <td class="ctr"><a class="btn small" href="{{ route('alternatif.show', $row['id']) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8">Tidak ada UMKM yang Perlu Pembinaan — semua UMKM sudah Layak (skor ≥ {{ number_format($ambang, 2, ',', '.') }}).</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2>Penjelasan</h2>
    <p>Skor SAW yang tinggi menunjukkan kesiapan UMKM; UMKM dengan skor terendah menjadi prioritas pembinaan.</p>
    <p class="note-inline">Ranking SAW tidak berubah: peringkat 1 tetap {{ $rank1 ? $rank1['kode'].' '.$rank1['nama'].' ('.number_format($rank1['skor'], 4, ',', '.').')' : '-' }}. Daftar di atas hanya membalik urutan untuk UMKM yang Perlu Pembinaan. Status tetap dipakai: Layak bila skor ≥ {{ number_format($ambang, 2, ',', '.') }} ({{ $jumlahLayak }} dari {{ $jumlahUmkm }} UMKM), Perlu Pembinaan bila skor &lt; {{ number_format($ambang, 2, ',', '.') }} ({{ count($prioritas) }} UMKM).</p>
</div>
@endsection
