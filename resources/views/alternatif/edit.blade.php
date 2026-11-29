@extends('layouts.app')
@section('title', 'Ubah UMKM')
@section('content')
<section class="card">
    <h2>Ubah UMKM: {{ $alternatif->kode }} {{ $alternatif->nama }}</h2>
    <p class="sub">Nilai matriks C1 sampai C5 dihitung otomatis dari data di bawah ini, mengikuti skala penilaian di tab Kriteria.</p>
    <form action="{{ route('alternatif.update', $alternatif) }}" method="POST">
        @csrf @method('PUT')
        @include('alternatif._form')
        <div class="btnrow">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a class="btn btn-ghost" href="{{ route('alternatif.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection
