@extends('layouts.app')

@section('title', 'Ubah Kriteria')

@section('content')
<div class="page-head">
    <div>
        <h1>Ubah Kriteria {{ $kriteria->kode }}</h1>
        <p>Perubahan bobot akan memengaruhi skor SAW dan ranking.</p>
    </div>
</div>
<section class="card">
    <form action="{{ route('kriteria.update', $kriteria) }}" method="POST">
        @csrf
        @method('PUT')
        @include('kriteria._form')
        <div style="display:flex;gap:10px">
            <button type="submit" class="btn btn-primary" data-confirm="Simpan perubahan kriteria {{ $kriteria->kode }}?" data-confirm-title="Simpan perubahan" data-confirm-label="Ya, simpan">Simpan Perubahan</button>
            <a class="btn btn-ghost" href="{{ route('kriteria.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection
