@extends('layouts.app')

@section('title', 'AHP')

@section('content')
@php
    $isManager = auth()->user() && auth()->user()->role === 'manager';
    $n = count($kriterias);
    // Opsi skala Saaty (ikut Space: 9..1, lalu 1/2..1/9).
    $saaty = [
        ['v' => 9, 'label' => '9'], ['v' => 8, 'label' => '8'], ['v' => 7, 'label' => '7'],
        ['v' => 6, 'label' => '6'], ['v' => 5, 'label' => '5'], ['v' => 4, 'label' => '4'],
        ['v' => 3, 'label' => '3'], ['v' => 2, 'label' => '2'], ['v' => 1, 'label' => '1'],
        ['v' => 0.5, 'label' => '1/2'], ['v' => 0.3333, 'label' => '1/3'], ['v' => 0.25, 'label' => '1/4'],
        ['v' => 0.2, 'label' => '1/5'], ['v' => 0.1667, 'label' => '1/6'], ['v' => 0.1429, 'label' => '1/7'],
        ['v' => 0.125, 'label' => '1/8'], ['v' => 0.1111, 'label' => '1/9'],
    ];
    $jumlahKolom = array_fill(0, $n, 0.0);
    foreach ($pairwise as $baris) {
        foreach ($baris as $j => $nilai) { $jumlahKolom[$j] += (float) $nilai; }
    }
@endphp

<div class="card">
    <h2>AHP: Bobot kriteria</h2>
    <p class="sub">Bobot dari perbandingan berpasangan, CR <span id="ahpCrSub">{{ number_format($cr, 4, ',', '.') }}</span>.</p>
    <p class="rolenote">{{ $isManager ? 'Role Manager: ubah perbandingan berpasangan pada tabel di bawah; bobot dan CR terhitung ulang otomatis.' : 'Role Admin: perbandingan AHP hanya bisa dilihat; yang mengubah perbandingan adalah Manager.' }}</p>
    @if($cr > 0.10)
        <div class="alert-warn" role="alert"><strong>Peringatan inkonsistensi: CR {{ number_format($cr, 4, ',', '.') }} melebihi batas 0,10.</strong> Bobot hasil perbandingan ini belum layak dipakai untuk ranking sampai perbandingan diperbaiki. Periksa kembali perbandingan yang saling bertentangan, lalu ubah sampai CR kembali di bawah atau sama dengan 0,10.</div>
    @endif
    <h3>Preferensi pengambil keputusan</h3>
    <ol class="steps">
        @foreach($preferences as $p)
            <li>{{ $p }}</li>
        @endforeach
    </ol>
</div>

<div class="card">
    <h3>Skala Saaty</h3>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th class="num">Nilai</th><th>Makna</th></tr></thead>
            <tbody>
                <tr><td class="num">1</td><td>Sama penting</td></tr>
                <tr><td class="num">3</td><td>Sedikit lebih penting</td></tr>
                <tr><td class="num">5</td><td>Lebih penting</td></tr>
                <tr><td class="num">7</td><td>Sangat lebih penting</td></tr>
                <tr><td class="num">9</td><td>Mutlak lebih penting</td></tr>
                <tr><td class="num">2, 4, 6, 8</td><td>Nilai tengah di antara dua penilaian berdekatan</td></tr>
                <tr><td class="num">1/x</td><td>Kebalikan: jika A terhadap B bernilai x, maka B terhadap A bernilai 1/x</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h3>Matriks perbandingan berpasangan</h3>
    @if($isManager)
        <form method="POST" action="{{ route('ahp.update') }}">
            @csrf
            @method('PUT')
    @endif
    <div class="tblwrap flat">
        <table>
            <thead><tr><th>Kriteria</th>@foreach($kriterias as $k)<th class="num">{{ $k->kode }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach($kriterias as $i => $ka)
                    <tr>
                        <td class="kode">{{ $ka->kode }}</td>
                        @foreach($kriterias as $j => $kb)
                            <td class="num">
                                @if($i === $j)
                                    1,0000
                                @elseif($isManager && $i < $j)
                                    <select class="ahp-sel" name="pairwise[{{ $ka->id }}][{{ $kb->id }}]" aria-label="Perbandingan {{ $ka->kode }} terhadap {{ $kb->kode }}">
                                        @foreach($saaty as $opt)
                                            <option value="{{ $opt['v'] }}"{{ abs($opt['v'] - (float) ($pairwise[$i][$j] ?? 1)) < 0.001 ? ' selected' : '' }}>{{ $opt['label'] }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    {{ number_format($i < $j ? (float) ($pairwise[$i][$j] ?? 1) : (1 / max((float) ($pairwise[$j][$i] ?? 1), 0.0001)), 4, ',', '.') }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td class="kode">Jumlah kolom</td>@foreach($jumlahKolom as $jk)<td class="num">{{ number_format($jk, 4, ',', '.') }}</td>@endforeach</tr>
            </tfoot>
        </table>
    </div>
    @if($isManager)
            <div class="btnrow" style="margin-top: 14px;">
                <button class="btn primary" type="submit" data-confirm="Perbandingan baru langsung dipakai untuk menghitung ulang bobot, CR, dan ranking." data-confirm-title="Simpan perbandingan AHP?" data-confirm-label="Ya, simpan">Simpan Perbandingan</button>
            </div>
        </form>
    @endif
</div>

<div class="card">
    <h3>Matriks ternormalisasi dan bobot</h3>
    <p class="sub">Tiap nilai dibagi jumlah kolomnya. Bobot = jumlah baris ÷ {{ $n }}.</p>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th>Kriteria</th>@foreach($kriterias as $k)<th class="num">{{ $k->kode }}</th>@endforeach<th class="num">Jumlah baris</th><th class="num">Bobot</th></tr></thead>
            <tbody>
                @foreach($kriterias as $i => $k)
                    <tr>
                        <td class="kode">{{ $k->kode }}</td>
                        @foreach($kriterias as $j => $k2)
                            <td class="num">{{ number_format($normalized[$i][$j] ?? $ternormalisasi[$i][$j] ?? 0, 4, ',', '.') }}</td>
                        @endforeach
                        <td class="num">{{ number_format(array_sum($normalized[$i] ?? $ternormalisasi[$i] ?? []), 4, ',', '.') }}</td>
                        <td class="num"><strong>{{ number_format($bobot[$i] ?? 0, 4, ',', '.') }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h3>Uji konsistensi</h3>
    <div class="tblwrap flat">
        <table>
            <tbody>
                <tr><td>λ maks</td><td class="num">{{ number_format($lambdaMax, 4, ',', '.') }}</td></tr>
                <tr><td>CI = (λ maks − n) / (n − 1)</td><td class="num">{{ number_format($ci, 4, ',', '.') }}</td></tr>
                <tr><td>RI (n = {{ $n }})</td><td class="num">{{ number_format($ri, 2, ',', '.') }}</td></tr>
                <tr><td>CR = CI / RI</td><td class="num">{{ number_format($cr, 4, ',', '.') }}</td></tr>
            </tbody>
        </table>
    </div>
    <p class="note-inline">
        @if($cr <= 0.10)
            <strong>CR {{ number_format($cr, 4, ',', '.') }} ≤ 0,10, konsisten, bobot dapat digunakan pada SAW.</strong>
        @else
            <strong>CR {{ number_format($cr, 4, ',', '.') }} &gt; 0,10, tidak konsisten, perbandingan perlu diperbaiki sebelum bobot dipakai.</strong>
        @endif
    </p>
</div>
@endsection
