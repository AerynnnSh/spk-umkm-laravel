{{-- Alur pengerjaan (Space: <ol class="flowsteps"> dengan tombol/link per
     langkah; done = ✓, now = langkah aktif). Mapping: Dashboard -1
     (tidak ada yang done/now), Kriteria 0, Alternatif 1, Matriks 2,
     AHP 3, Perhitungan 4, Ranking 5. --}}
@php
    $flowSteps = [
        ['label' => 'Kriteria', 'route' => 'kriteria.index'],
        ['label' => 'Alternatif', 'route' => 'alternatif.index'],
        ['label' => 'Matriks', 'route' => 'matriks.index'],
        ['label' => 'AHP', 'route' => 'ahp.index'],
        ['label' => 'Perhitungan', 'route' => 'perhitungan.index'],
        ['label' => 'Ranking', 'route' => 'ranking.index'],
    ];
    $stepIdx = $stepIdx ?? -1;
@endphp
<ol class="flowsteps" aria-label="Alur kerja SPK">
    @foreach($flowSteps as $i => $step)
        <li><a class="flowstep {{ $i < $stepIdx ? 'done' : ($i === $stepIdx ? 'now' : '') }}" href="{{ route($step['route']) }}" aria-current="{{ $i === $stepIdx ? 'step' : 'false' }}"><span class="n" aria-hidden="true">{{ $i < $stepIdx ? '✓' : $i + 1 }}</span>{{ $step['label'] }}</a></li>@if(!$loop->last)<li class="flowsep" aria-hidden="true"></li>@endif
    @endforeach
</ol>
