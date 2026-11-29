@extends('layouts.app')

@section('title', 'Matriks')

@section('content')
@php
    $isAdmin = auth()->user() && auth()->user()->role === 'admin';
    $cr = $hero['cr'] ?? 0.0335;
    $skala = ['C1' => ['min' => 1, 'max' => 4], 'C2' => ['min' => 0, 'max' => null], 'C3' => ['min' => 0, 'max' => 3], 'C4' => ['min' => 1, 'max' => 3], 'C5' => ['min' => 0, 'max' => 2]];
@endphp

{{-- Kartu Bobot kriteria (W) --}}
<div class="card">
    <h2>Bobot kriteria (W)</h2>
    <p class="sub">Nilai awal adalah bobot dari AHP (CR {{ number_format($cr, 4, ',', '.') }}). Geser slider atau ketik angkanya sebagai draf: ranking belum berubah sampai Anda menekan <strong>Terapkan bobot</strong> dan mengonfirmasi. Total bobot harus <strong>1,00</strong>.</p>
    <p class="rolenote">{{ $isAdmin ? 'Role Admin: bobot bisa diubah manual lewat form ini.' : 'Role Manager: bobot mengikuti hasil AHP, form dinonaktifkan.' }}</p>
    <form method="POST" action="{{ route('matriks.bobot') }}" id="bobotForm">
        @csrf
        <div class="bobot-list">
            @foreach($kriterias as $j => $k)
                <div class="bobot-item">
                    <div>
                        <label for="b{{ $j }}">{{ $k->kode }}, {{ $k->nama }}</label>
                        <span class="kn">Jenis: {{ ucfirst($k->jenis) }}, maksimum data {{ $maks[$k->id] ?? 0 }}</span>
                    </div>
                    <input type="text" id="b{{ $j }}" name="bobot[{{ $k->id }}]" value="{{ number_format((float) $k->bobot, 4, ',', '.') }}" data-bobot-input="{{ $k->kode }}" data-bobot-old="{{ number_format((float) $k->bobot, 4, ',', '.') }}" data-bobot-label="{{ $k->kode }} {{ $k->nama }}" aria-label="Bobot {{ $k->kode }}"{{ $isAdmin ? '' : ' disabled' }}>
                    <input type="range" id="s{{ $j }}" min="0" max="1" step="0.0001" value="{{ number_format((float) $k->bobot, 4, '.', '') }}" data-bobot-slider="{{ $k->kode }}" aria-label="Geser bobot {{ $k->kode }}"{{ $isAdmin ? '' : ' disabled' }}>
                </div>
            @endforeach
        </div>
        <div class="totalbar ok" id="totalBar">
            <span>Total bobot:</span><span class="tv" id="bobotTotal">1,00</span>
            <span id="totalMsg">Total draf sesuai, 1,00. Tekan Terapkan bobot lalu konfirmasi untuk memakai bobot ini pada ranking.</span>
        </div>
        <p class="field-error" id="bobotError"{{ $errors->has('bobot') ? '' : ' hidden' }}>{{ $errors->first('bobot') }}</p>
        <div class="btnrow">
            <button class="btn primary" type="button" data-confirm="Bobot baru ini langsung dipakai untuk menghitung ulang skor SAW dan ranking." data-confirm-title="Simpan bobot manual?" data-confirm-label="Ya, simpan"{{ $isAdmin ? '' : ' disabled' }}>Terapkan bobot</button>
            <button class="btn" type="button" data-bobot-action="bobot-rata" data-confirm="Bobot baru ini langsung dipakai untuk menghitung ulang skor SAW dan ranking." data-confirm-title="Reset bobot sama rata?" data-confirm-label="Ya, simpan"{{ $isAdmin ? '' : ' disabled' }}>Reset sama rata</button>
            <button class="btn" type="button" data-bobot-action="bobot-seimbang" data-confirm="Bobot baru ini langsung dipakai untuk menghitung ulang skor SAW dan ranking." data-confirm-title="Seimbangkan bobot ke total 1,00?" data-confirm-label="Ya, simpan"{{ $isAdmin ? '' : ' disabled' }}>Seimbangkan ke total 1,00</button>
        </div>
    </form>
</div>

{{-- Kartu Matriks keputusan (X) --}}
<div class="card">
    <h2>Matriks keputusan (X)</h2>
    <p class="sub">Nilai tiap UMKM pada setiap kriteria, dari sheet Matriks Keputusan. Baris terbawah adalah nilai maksimum dan minimum tiap kriteria. Nilai maksimum inilah pembagi pada normalisasi SAW.</p>
    <p class="rolenote">{{ $isAdmin ? 'Role Admin: nilai matriks keputusan bisa diubah.' : 'Role Manager: nilai matriks hanya bisa dilihat, tidak bisa diubah.' }}</p>
    @if($errors->any() && ! $errors->has('bobot'))
        <div class="alert-error" id="matriksError" role="alert">{{ $errors->first() }}</div>
    @else
        <div class="alert-error" id="matriksError" role="alert" hidden></div>
    @endif
    <form method="GET" action="{{ route('matriks.index') }}" data-autosubmit>
        <div class="toolbar">
            <div class="search"><input type="search" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama usaha atau kode" aria-label="Cari di matriks"></div>
            <div class="spacer"></div>
            <span class="small">Menampilkan {{ $alternatifs->count() }} dari {{ $totalBaris }} baris</span>
        </div>
    </form>
    <form method="POST" action="{{ route('matriks.update') }}">
        @csrf
        @method('PUT')
        <div class="tblwrap">
            <table>
                <thead><tr><th>Kode</th><th class="hide-m">Nama usaha</th>
                    @foreach($kriterias as $k)
                        <th class="num">{{ $k->kode }}<br>{{ $k->nama }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @foreach($alternatifs as $alt)
                        <tr>
                            <td class="kode">{{ $alt->kode }}</td>
                            <td class="nm hide-m">{{ $alt->nama }}</td>
                            @foreach($kriterias as $j => $k)
                                @php
                                    $sk = $skala[$k->kode] ?? ['min' => 0, 'max' => null];
                                    $val = $matriks[$alt->id][$k->id] ?? 0;
                                @endphp
                                <td class="num">
                                    @if($isAdmin)
                                        <input class="mx" type="number" min="{{ $sk['min'] }}"{{ $sk['max'] !== null ? ' max='.$sk['max'] : '' }} step="any" name="matriks[{{ $alt->id }}][{{ $k->id }}]" value="{{ $val }}" aria-label="Nilai {{ $alt->kode }} pada {{ $k->kode }}">
                                    @else
                                        {{ $val }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><td class="kode">Maks</td><td class="hide-m">Maksimum (pembagi normalisasi)</td>
                        @foreach($kriterias as $k)<td class="num">{{ $maks[$k->id] ?? 0 }}</td>@endforeach
                    </tr>
                    <tr><td class="kode">Min</td><td class="hide-m">Minimum</td>
                        @foreach($kriterias as $k)<td class="num">{{ $mins[$k->id] ?? 0 }}</td>@endforeach
                    </tr>
                </tfoot>
            </table>
        </div>
        @if($isAdmin)
            <div class="btnrow" style="margin-top: 14px;">
                <button class="btn primary" type="submit" data-confirm="Semua perubahan nilai matriks akan disimpan. Normalisasi, skor SAW, dan ranking dihitung ulang." data-confirm-title="Simpan matriks?" data-confirm-label="Ya, simpan">Simpan Matriks</button>
            </div>
        @endif
    </form>
</div>
@endsection
