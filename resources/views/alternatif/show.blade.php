@extends('layouts.app')

@section('title', 'Detail ' . $alternatif->nama)

@section('content')
<div class="card">
    <h2>{{ $alternatif->kode }} {{ $alternatif->nama }}</h2>
    <p class="sub">{{ $alternatif->jenis_usaha }} &middot; Skor SAW {{ number_format($skor ?? 0, 4, ',', '.') }} &middot; Peringkat {{ $peringkat ?? '-' }}</p>
    @if(auth()->user() && auth()->user()->role === 'admin')
        <div class="btnrow"><a class="btn primary" href="{{ route('alternatif.edit', $alternatif) }}">Ubah UMKM</a></div>
    @endif
</div>

<div class="kpi-row">
    <div class="kpi-card">
        <p class="kpi-label">Skor akhir (V)</p>
        <p class="kpi-value">{{ number_format($skor ?? 0, 4, ',', '.') }}</p>
        <p class="kpi-sub">Skor preferensi SAW</p>
    </div>
    <div class="kpi-card">
        <p class="kpi-label">Peringkat</p>
        <p class="kpi-value">{{ $peringkat ?? '-' }}</p>
        <p class="kpi-sub">dari {{ $totalUmkm ?? 60 }} UMKM</p>
    </div>
    <div class="kpi-card">
        <p class="kpi-label">Status</p>
        <p class="kpi-value" style="font-size: 25px;">@if(($skor ?? 0) >= 0.70) Layak @else Perlu pembinaan @endif</p>
        <p class="kpi-sub">Ambang Layak 0,70</p>
    </div>
</div>

<div class="card">
    <h2>Data UMKM</h2>
    <dl class="detail-meta">
        <div><dt>Kode</dt><dd>{{ $alternatif->kode }}</dd></div>
        <div><dt>Nama</dt><dd>{{ $alternatif->nama }}</dd></div>
        <div><dt>Jenis usaha</dt><dd>{{ $alternatif->jenis_usaha }}</dd></div>
        <div><dt>Tanggal daftar</dt><dd>{{ $alternatif->tanggal_daftar ? \Carbon\Carbon::parse($alternatif->tanggal_daftar)->format('d/m/Y') : '-' }}</dd></div>
        <div><dt>Legalitas</dt><dd>{{ $alternatif->legalitas ?? '-' }}</dd></div>
        <div><dt>Jumlah karyawan</dt><dd>{{ $alternatif->jumlah_karyawan ?? 0 }} orang</dd></div>
        <div><dt>Facebook</dt><dd>{{ $alternatif->facebook ? 'Ya' : 'Tidak' }}</dd></div>
        <div><dt>Instagram</dt><dd>{{ $alternatif->instagram ? 'Ya' : 'Tidak' }}</dd></div>
        <div><dt>Marketplace</dt><dd>{{ is_array($alternatif->marketplace) ? implode(', ', $alternatif->marketplace) : ($alternatif->marketplace ?? '-') }}</dd></div>
        <div><dt>Rantai usaha</dt><dd>{{ $alternatif->rantai_usaha ?? '-' }}</dd></div>
        <div><dt>Nasabah simpanan</dt><dd>{{ in_array(strtoupper((string) ($alternatif->nasabah_simpanan ?? '')), ['BRI', 'BANK LAIN', 'BELUM'], true) ? strtoupper((string) $alternatif->nasabah_simpanan) : ($alternatif->nasabah_simpanan ? 'BRI' : 'BELUM') }}</dd></div>
        <div><dt>Nasabah pinjaman</dt><dd>{{ in_array(strtoupper((string) ($alternatif->nasabah_pinjaman ?? '')), ['BRI', 'BANK LAIN', 'BELUM'], true) ? strtoupper((string) $alternatif->nasabah_pinjaman) : ($alternatif->nasabah_pinjaman ? 'BRI' : 'BELUM') }}</dd></div>
    </dl>
</div>

<div class="card">
    <h2>Kontribusi tiap kriteria</h2>
    <p class="sub">Nilai ternormalisasi dikali bobot AHP menghasilkan kontribusi. Jumlah kontribusi sama dengan skor akhir.</p>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th>Kriteria</th><th class="num">Nilai mentah</th><th class="num">Nilai maks</th><th class="num">Ternormalisasi</th><th class="num">Bobot</th><th class="num">Kontribusi</th></tr></thead>
            <tbody>
                @foreach(($kontribusi ?? []) as $row)
                    <tr>
                        <td><span class="kode">{{ is_array($row) ? ($row['kode'] ?? '') : $row->kode }}</span> {{ is_array($row) ? ($row['nama'] ?? '') : $row->nama }}</td>
                        <td class="num">{{ is_array($row) ? ($row['mentah'] ?? $row['nilai'] ?? 0) : ($row->mentah ?? 0) }}</td>
                        <td class="num">{{ is_array($row) ? ($row['maks'] ?? $row['max'] ?? 0) : ($row->maks ?? 0) }}</td>
                        <td class="num">{{ number_format(is_array($row) ? ($row['ternormalisasi'] ?? 0) : $row->ternormalisasi, 4, ',', '.') }}</td>
                        <td class="num">{{ number_format(is_array($row) ? ($row['bobot'] ?? 0) : $row->bobot, 4, ',', '.') }}</td>
                        <td class="num score">{{ number_format(is_array($row) ? ($row['kontribusi'] ?? 0) : $row->kontribusi, 4, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr><td colspan="5"><strong>Skor akhir (V)</strong></td><td class="num score">{{ number_format($skor ?? 0, 4, ',', '.') }}</td></tr></tfoot>
        </table>
    </div>
    <p class="mt"><a href="{{ route('ranking.index') }}">Kembali ke ranking</a></p>
</div>
@endsection
