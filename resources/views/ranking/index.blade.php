@extends('layouts.app')
@section('title', 'Ranking')
@section('content')
<div class="page-head">
    <div>
        <h1>Ranking UMKM Binaan</h1>
        <p>Seluruh {{ count($ranking ?? []) }} UMKM diurutkan dari skor SAW tertinggi. Status Layak untuk skor 0,70 ke atas.</p>
    </div>
</div>
@include('partials.steps')
<section class="card">
    <div class="table-wrap table-scroll">
        <table class="table">
            <thead><tr><th>Peringkat</th><th>Kode</th><th>Nama</th><th>Jenis</th><th class="num">Skor</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach($ranking as $row)
                    @php $skor = is_array($row) ? ($row['skor'] ?? $row['nilai'] ?? 0) : ($row->skor ?? $row->nilai ?? 0); $kode = is_array($row) ? ($row['kode'] ?? '') : $row->kode; @endphp
                    <tr>
                        <td>{{ is_array($row) ? ($row['peringkat'] ?? $row['rank'] ?? $loop->iteration) : ($row->peringkat ?? $loop->iteration) }}</td>
                        <td class="code">{{ $kode }}</td>
                        <td>{{ is_array($row) ? ($row['nama'] ?? '') : $row->nama }}</td>
                        <td>{{ is_array($row) ? ($row['jenis_usaha'] ?? $row['jenis'] ?? '') : ($row->jenis_usaha ?? '') }}</td>
                        <td class="num score">{{ number_format($skor, 4, ',', '.') }}</td>
                        <td>@if($skor >= 0.70)<span class="status"><span class="dot dot-green"></span>Layak</span>@else<span class="status"><span class="dot dot-neutral"></span>Perlu pembinaan</span>@endif</td>
                        <td><a class="btn btn-ghost btn-sm" href="{{ route('alternatif.show', is_array($row) ? ($row['id'] ?? $kode) : $kode) }}">Lihat Detail</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
