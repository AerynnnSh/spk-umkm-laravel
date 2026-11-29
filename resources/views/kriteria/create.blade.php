@extends('layouts.app')

@section('title', 'Tambah Kriteria')

@section('content')
<div class="page-head">
    <div>
        <h1>Tambah Kriteria</h1>
        <p>Isi data kriteria baru. Bobot total semua kriteria harus tetap 1,00.</p>
    </div>
</div>
<section class="card">
    <form action="{{ route('kriteria.store') }}" method="POST">
        @csrf
        @include('kriteria._form')
        <div style="display:flex;gap:10px">
            <button type="submit" class="btn btn-primary" data-confirm="Simpan kriteria baru ini?" data-confirm-title="Simpan kriteria" data-confirm-label="Ya, simpan">Simpan</button>
            <a class="btn btn-ghost" href="{{ route('kriteria.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection
