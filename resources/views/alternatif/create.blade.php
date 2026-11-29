@extends('layouts.app')
@section('title', 'Tambah UMKM')
@section('content')
<section class="card">
    <h2>Tambah UMKM</h2>
    <p class="sub">Nilai matriks C1 sampai C5 dihitung otomatis dari data di bawah ini, mengikuti skala penilaian di tab Kriteria.</p>
    <form action="{{ route('alternatif.store') }}" method="POST">
        @csrf
        @include('alternatif._form')
        <div class="btnrow">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a class="btn btn-ghost" href="{{ route('alternatif.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection
