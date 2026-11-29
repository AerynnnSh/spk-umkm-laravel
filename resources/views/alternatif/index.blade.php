@extends('layouts.app')

@section('title', 'Alternatif')

@section('content')
@php
    $isAdmin = auth()->user() && auth()->user()->role === 'admin';
    // Tampilan marketplace (ikut Space, uppercase): "Lainnya" jadi
    // "YANG LAIN", "Blibli" jadi "BLIBLI.COM".
    $tampilMp = function ($mp) {
        $daftar = is_array($mp) ? $mp : [];
        $map = array_map(function ($m) {
            return $m === 'Lainnya' ? 'YANG LAIN' : ($m === 'Blibli' ? 'BLIBLI.COM' : strtoupper($m));
        }, $daftar);
        return $map !== [] ? implode(', ', $map) : '-';
    };
    // Nasabah: boolean true = BRI, false = BELUM (keputusan ronde ini).
    $tampilNasabah = function ($v) { $s = strtoupper((string) $v); return in_array($s, ['BRI', 'BANK LAIN', 'BELUM'], true) ? $s : ($v ? 'BRI' : 'BELUM'); };
@endphp

<div class="card">
    <h2>Data alternatif, {{ $totalUmkm }} UMKM</h2>
    <p class="sub">Data mentah dari sheet Data Alternatif: {{ $totalUmkm }} pendaftar terbaru 2025 sampai 2026, urut dari tanggal daftar paling baru. Data pribadi (nama pemilik, NIK, kontak, alamat) tidak ditampilkan, sama seperti di file Excel.</p>
    <p class="rolenote">{{ $isAdmin ? 'Role Admin: data UMKM bisa ditambah, diubah, dan dihapus.' : 'Role Manager: data hanya bisa dilihat, tidak bisa diubah.' }}</p>
    <p class="hint">Klik baris untuk lihat rincian</p>
    <form method="GET" action="{{ route('alternatif.index') }}" data-autosubmit>
        <div class="toolbar">
            <div class="search"><input type="search" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama usaha atau kode" aria-label="Cari alternatif"></div>
            <div style="flex: 0 1 210px;">
                <select name="jenis_usaha" aria-label="Filter jenis usaha">
                    <option value="">Semua jenis usaha</option>
                    @foreach($jenisUsaha as $jenis)
                        <option value="{{ $jenis }}"{{ ($filterJenis ?? '') === $jenis ? ' selected' : '' }}>{{ $jenis }}</option>
                    @endforeach
                </select>
            </div>
            <div class="spacer"></div>
            <span class="small">Menampilkan {{ $alternatifs->count() }} dari {{ $totalUmkm }} UMKM</span>
            @if($isAdmin)
                <a class="btn primary" href="{{ route('alternatif.create') }}">Tambah UMKM</a>
            @endif
        </div>
    </form>
    @if(request('search') || request('jenis_usaha'))
        <p class="small" style="margin: 0 0 10px;"><a href="{{ route('alternatif.index') }}">Reset filter</a></p>
    @endif
    <div class="tblwrap">
        <table>
            <thead><tr>
                <th>Kode</th><th>Nama usaha</th><th class="hide-m">Tgl. daftar</th><th>Jenis</th>
                <th>Legalitas</th><th class="num">Karyawan</th>
                <th class="ctr hide-m">FB</th><th class="ctr hide-m">IG</th><th class="hide-m">Marketplace</th>
                <th class="hide-m">Rantai usaha</th><th class="hide-m">Nasabah simpanan</th><th class="hide-m">Nasabah pinjaman</th>
                @if($isAdmin)<th>Aksi</th>@endif
            </tr></thead>
            <tbody>
                @forelse($alternatifs as $alt)
                    <tr class="clickable" data-href="{{ route('alternatif.show', $alt) }}" tabindex="0" title="Klik untuk lihat rincian">
                        <td class="kode">{{ $alt->kode }}</td>
                        <td class="nm">{{ $alt->nama }}</td>
                        <td class="hide-m num">{{ $alt->tanggal_daftar ? \Carbon\Carbon::parse($alt->tanggal_daftar)->format('d/m/Y') : '-' }}</td>
                        <td>{{ strtoupper($alt->jenis_usaha) }}</td>
                        <td>{{ strtoupper($alt->legalitas ?? '-') }}</td>
                        <td class="num">{{ $alt->jumlah_karyawan ?? 0 }}</td>
                        <td class="ctr hide-m">{{ $alt->facebook ? 'Ada' : '-' }}</td>
                        <td class="ctr hide-m">{{ $alt->instagram ? 'Ada' : '-' }}</td>
                        <td class="hide-m">{{ $tampilMp($alt->marketplace) }}</td>
                        <td class="hide-m">{{ strtoupper($alt->rantai_usaha ?? '-') }}</td>
                        <td class="hide-m">{{ $tampilNasabah($alt->nasabah_simpanan) }}</td>
                        <td class="hide-m">{{ $tampilNasabah($alt->nasabah_pinjaman) }}</td>
                        @if($isAdmin)
                            <td style="white-space: nowrap;">
                                <a class="btn small" href="{{ route('alternatif.edit', $alt) }}">Ubah</a>
                                <form method="POST" action="{{ route('alternatif.destroy', $alt) }}" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn small" type="submit" data-confirm="UMKM {{ $alt->kode }} {{ $alt->nama }} akan dihapus. Nilai matriks dan hasil perhitungannya juga ikut terhapus." data-confirm-title="Hapus UMKM {{ $alt->kode }}?" data-confirm-label="Ya, hapus" data-confirm-danger>Hapus</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="13">Tidak ada UMKM yang ditemukan. Coba hapus kata kunci pencarian, pilih "Semua jenis usaha", atau tambah UMKM baru lewat tombol Tambah UMKM.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="note-inline">Di layar kecil, beberapa kolom disembunyikan agar tabel tetap terbaca. Data lengkapnya tetap dipakai penuh pada matriks keputusan, dan tabel dapat digeser di dalam wadahnya.</p>
</div>
@endsection
