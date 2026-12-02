@extends('layouts.app')

@section('title', 'Kriteria')

@section('content')
@php $isAdmin = auth()->user() && auth()->user()->role === 'admin'; @endphp

<div class="card">
    <h2>Tabel kriteria</h2>
    <p class="sub">Kriteria awal berasal dari sheet Kriteria pada file Excel. Kriteria bisa ditambah, diubah, dan dihapus oleh Admin, dan setiap perubahan menghitung ulang matriks, bobot, AHP, dan ranking.</p>
    <p class="rolenote">{{ $isAdmin ? 'Role Admin: kriteria bisa ditambah, diubah, dan dihapus.' : 'Role Manager: kriteria hanya bisa dilihat, tidak bisa diubah.' }}</p>
    <div class="toolbar">
        <span class="small">Perubahan tersimpan di database.</span>
        <div class="spacer"></div>
        @if($isAdmin)
            <form method="POST" action="{{ route('kriteria.reset') }}" style="display: contents;">
                @csrf
                <button class="btn" type="submit" data-confirm="Semua perubahan yang tersimpan di database (UMKM, kriteria, bobot, matriks, dan AHP) akan diganti kembali ke data awal: 60 UMKM dan 5 kriteria dari file Excel." data-confirm-title="Reset ke data awal dari file Excel?" data-confirm-label="Ya, reset" data-confirm-danger>Reset ke data awal (Excel)</button>
            </form>
            <a class="btn primary" href="#formKritCard">Tambah Kriteria</a>
        @endif
    </div>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th>Kode</th><th>Kriteria</th><th>Jenis</th><th>Skala penilaian</th><th class="hide-m">Kolom sumber data</th><th class="hide-m">Alasan</th>@if($isAdmin)<th>Aksi</th>@endif</tr></thead>
            <tbody>
                @foreach($kriterias as $k)
                    <tr>
                        <td class="kode">{{ $k->kode }}</td>
                        <td class="nm">{{ $k->nama }}</td>
                        <td>{{ ucfirst($k->jenis) }}</td>
                        <td>{{ $k->skala_penilaian ?? '-' }}</td>
                        <td class="hide-m small">{{ $k->sumber_data ?? '-' }}</td>
                        <td class="hide-m">{{ $k->alasan ?? '-' }}</td>
                        @if($isAdmin)
                            <td style="white-space: nowrap;">
                                <a class="btn small" href="{{ route('kriteria.index', ['edit' => $k->id]) }}">Ubah</a>
                                <form method="POST" action="{{ route('kriteria.destroy', $k) }}" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn small" type="submit" data-confirm="Kriteria {{ $k->kode }} {{ $k->nama }} akan dihapus. Nilai matriks dan perbandingan AHP terkait ikut terhapus, lalu ranking dihitung ulang." data-confirm-title="Hapus kriteria {{ $k->kode }}?" data-confirm-label="Ya, hapus" data-confirm-danger>Hapus</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@if($isAdmin)
    @include('kriteria._form', ['editKriteria' => $editKriteria ?? null])
@endif

<div class="card">
    <h3>Rumus yang dipakai (SAW)</h3>
    <div class="formula">
        <p>Normalisasi kriteria benefit:</p>
        <p class="fl">R<sub>ij</sub> = X<sub>ij</sub> / maks(X<sub>j</sub>)</p>
        <p style="margin-top:12px">Skor akhir (nilai preferensi):</p>
        <p class="fl">V<sub>i</sub> = Σ<sub>j</sub> ( W<sub>j</sub> × R<sub>ij</sub> )</p>
    </div>
    <p class="note-inline">X<sub>ij</sub> = nilai alternatif i pada kriteria j, R<sub>ij</sub> = nilai ternormalisasi (0 sampai 1), W<sub>j</sub> = bobot kriteria j, V<sub>i</sub> = skor akhir. Alternatif dengan V terbesar menempati peringkat 1.</p>
</div>
@endsection
