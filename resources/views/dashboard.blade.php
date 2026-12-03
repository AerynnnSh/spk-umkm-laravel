@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $totalUmkm = $kpi['total_umkm'] ?? count($ranking ?? []);
    $rataSaw = $kpi['rata_saw'] ?? 0;
    $layak = $kpi['layak'] ?? 0;
    $dominan = $kpi['bobot_dominan'] ?? ['nama' => '-', 'nilai' => 0];
    $top3List = $top3 ?? array_slice($ranking ?? [], 0, 3);
    $top5List = $top5 ?? array_slice($ranking ?? [], 0, 5);
    $cr = $hero['cr'] ?? 0.0335;
    $fmt4 = fn ($n) => number_format((float) $n, 4, ',', '.');
    $fmt1 = fn ($n) => number_format((float) $n, 1, ',', '.');
    $pctLayak = $totalUmkm > 0 ? round($layak / $totalUmkm * 100, 1) : 0;
    $pctPerlu = $totalUmkm > 0 ? round(($totalUmkm - $layak) / $totalUmkm * 100, 1) : 0;
    $selisihRata = abs($rataSaw - 0.70);
    $arahRata = $rataSaw >= 0.70 ? 'di atas' : 'di bawah';
    // Penjelasan angka KPI (klik kartu): judul + kalimat + baris label:nilai.
    $infoKpi = [
        'total' => [
            'judul' => 'Total UMKM dinilai',
            'sub' => 'Jumlah pendaftar binaan Rumah BUMN yang sudah dinilai pada periode aktif.',
            'baris' => [
                ['UMKM dinilai', $totalUmkm . ' UMKM'],
                ['Kriteria penilaian', count($kriterias ?? []) . ' kriteria'],
            ],
        ],
        'rata' => [
            'judul' => 'Rata-rata skor SAW',
            'sub' => 'Rata-rata skor akhir SAW dari ' . $totalUmkm . ' UMKM. Ambang layak 0,70.',
            'baris' => [
                ['Rata-rata skor SAW', $fmt4($rataSaw)],
                ['Ambang layak', '0,70'],
                ['Selisih dari ambang', $fmt4($selisihRata) . ' ' . $arahRata . ' ambang'],
            ],
        ],
        'layak' => [
            'judul' => 'UMKM layak dibina',
            'sub' => 'UMKM dengan skor SAW 0,70 ke atas.',
            'baris' => [
                ['Layak dibina', $layak . ' dari ' . $totalUmkm . ' UMKM (' . $fmt1($pctLayak) . '%)'],
                ['Perlu pembinaan', ($totalUmkm - $layak) . ' UMKM (' . $fmt1($pctPerlu) . '%)'],
                ['Ambang layak', 'skor SAW ≥ 0,70'],
            ],
        ],
        'dominan' => [
            'judul' => 'Bobot kriteria dominan',
            'sub' => 'Kriteria dengan bobot terbesar dari AHP.',
            'baris' => [
                ['Kriteria dominan', $dominan['nama']],
                ['Bobot', $fmt4($dominan['nilai'])],
                ['CR AHP', $fmt4($cr) . ' (konsisten, ≤ 0,10)'],
            ],
        ],
    ];
@endphp

{{-- Kartu KPI (Space: kartu 2 dan 3 primary). Klik kartu untuk penjelasan angkanya. --}}
<div class="kpi-row" aria-label="Indikator utama">
    <div class="kpi-card clickable" tabindex="0" role="button" data-info='@json($infoKpi['total'])' aria-label="Total UMKM dinilai: {{ $totalUmkm }}. Klik untuk penjelasan.">
        <p class="kpi-label">Total UMKM dinilai</p>
        <p class="kpi-value">{{ $totalUmkm }}</p>
        <p class="kpi-sub">pendaftar binaan Rumah BUMN</p>
    </div>
    <div class="kpi-card primary clickable" tabindex="0" role="button" data-info='@json($infoKpi['rata'])' aria-label="Rata-rata skor SAW: {{ $fmt4($rataSaw) }}. Klik untuk penjelasan.">
        <p class="kpi-label">Rata-rata skor SAW</p>
        <p class="kpi-value">{{ number_format($rataSaw, 4, ',', '.') }}</p>
        <p class="kpi-sub">Bandingkan dengan ambang layak 0,70 di kartu sebelahnya</p>
    </div>
    <div class="kpi-card primary clickable" tabindex="0" role="button" data-info='@json($infoKpi['layak'])' aria-label="UMKM layak dibina: {{ $layak }} dari {{ $totalUmkm }}. Klik untuk penjelasan.">
        <p class="kpi-label">UMKM layak dibina</p>
        <p class="kpi-value">{{ $layak }}</p>
        <p class="kpi-sub">dari {{ $totalUmkm }} UMKM (skor SAW ≥ 0,70)</p>
    </div>
    <div class="kpi-card clickable" tabindex="0" role="button" data-info='@json($infoKpi['dominan'])' aria-label="Bobot kriteria dominan: {{ $dominan['nama'] }}, {{ $fmt4($dominan['nilai']) }}. Klik untuk penjelasan.">
        <p class="kpi-label">Bobot kriteria dominan</p>
        <p class="kpi-value">{{ number_format($dominan['nilai'], 4, ',', '.') }}</p>
        <p class="kpi-sub">{{ $dominan['nama'] }}</p>
    </div>
</div>
<p class="hint">Klik kartu untuk penjelasan angkanya.</p>

{{-- Top 3 (Space: <button class="top3-item">; di Laravel tautan ke
     halaman rincian UMKM karena detail inline ada di Perhitungan) --}}
<div class="top3" aria-label="Tiga UMKM peringkat teratas">
    @foreach($top3List as $i => $item)
        <a class="top3-item{{ ($item['peringkat'] ?? $i + 1) === 1 ? ' first' : '' }}" href="{{ route('alternatif.show', $item['id']) }}">
            <span class="top3-rank"><span class="rn">Peringkat {{ $item['peringkat'] ?? $i + 1 }}</span><span class="sc">{{ number_format($item['skor'], 4, ',', '.') }}</span></span>
            <span class="top3-name"><span class="kode">{{ $item['kode'] }}</span> {{ $item['nama'] }}</span>
            <span class="top3-meta">{{ ucfirst(strtolower($item['jenis_usaha'])) }} · skor akhir SAW, klik untuk rincian</span>
            <span class="top3-track" aria-hidden="true"><span class="top3-fill" style="--w: {{ number_format(max(0, min(100, $item['skor'] * 100)), 1, '.', '') }}%; --i: {{ $i }};"></span></span>
        </a>
    @endforeach
</div>

{{-- Ringkasan kasus (teks STATIS, ikut Space) --}}
<div class="card">
    <h2>Ringkasan kasus</h2>
    <p class="sub">Rumah BUMN menerima banyak pendaftar UMKM binaan. Agar urutan pembinaan tidak dipilih secara manual, {{ $totalUmkm }} pendaftar terbaru dinilai dengan {{ count($kriterias ?? []) }} kriteria, lalu diperingkat dengan SAW.</p>
    <ol class="steps">
        <li><span class="t">Data alternatif.</span> <span class="d">{{ $totalUmkm }} UMKM beserta data mentahnya dari formulir pendaftaran.</span></li>
        <li><span class="t">Matriks keputusan.</span> <span class="d">Data mentah diubah menjadi nilai C1 sampai C5 sesuai skala penilaian.</span></li>
        <li><span class="t">Bobot kriteria.</span> <span class="d">Bobot dari AHP (CR {{ number_format($cr, 4, ',', '.') }}).</span></li>
        <li><span class="t">Normalisasi.</span> <span class="d">R = nilai dibagi nilai maksimum tiap kriteria (semua benefit).</span></li>
        <li><span class="t">Skor dan ranking.</span> <span class="d">V = jumlah dari (R × bobot), diurutkan dari skor tertinggi.</span></li>
    </ol>
    <div class="btnrow">
        <a class="btn primary" href="{{ route('ranking.index') }}">Lihat ranking akhir</a>
        <a class="btn amber" href="{{ route('matriks.index') }}">Atur bobot kriteria</a>
    </div>
</div>

{{-- 5 kriteria penilaian --}}
<div class="card">
    <h3>{{ count($kriterias ?? []) }} kriteria penilaian</h3>
    <p class="sub">Semua kriteria berjenis Benefit, makin besar nilainya makin baik. Skala lengkap dan alasannya ada di bagian Kriteria.</p>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th>Kode</th><th>Kriteria</th><th>Jenis</th><th class="num">Maksimum data</th><th class="num">Bobot aktif</th></tr></thead>
            <tbody>
                @foreach($kriterias as $j => $k)
                    <tr>
                        <td class="kode">{{ $k->kode }}</td>
                        <td class="nm">{{ $k->nama }}</td>
                        <td>{{ ucfirst($k->jenis) }}</td>
                        <td class="num">{{ $maks[$j] ?? 0 }}</td>
                        <td class="num">{{ number_format((float) $k->bobot, 4, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Komposisi UMKM --}}
<div class="card">
    <h3>Komposisi {{ $totalUmkm }} UMKM</h3>
    <p class="sub">Berdasarkan jenis usaha pada data pendaftaran. Klik baris untuk melihat jumlah dan persentasenya.</p>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th>Jenis usaha</th><th class="num">Jumlah UMKM</th><th class="num">Persentase</th></tr></thead>
            <tbody>
                @foreach($komposisi as $jenis => $jumlah)
                    @php
                        $pctJenis = $totalUmkm > 0 ? round($jumlah / $totalUmkm * 100, 1) : 0;
                        $namaJenis = ucfirst(strtolower($jenis));
                        $infoJenis = [
                            'judul' => 'Komposisi: ' . $namaJenis,
                            'sub' => $jumlah . ' dari ' . $totalUmkm . ' UMKM (' . $fmt1($pctJenis) . '%) bergerak di bidang ' . strtolower($jenis) . '.',
                            'baris' => [
                                ['Jenis usaha', $namaJenis],
                                ['Jumlah UMKM', $jumlah . ' UMKM'],
                                ['Persentase', $fmt1($pctJenis) . '% dari ' . $totalUmkm . ' UMKM'],
                            ],
                        ];
                    @endphp
                    <tr class="clickable" tabindex="0" role="button" data-info='@json($infoJenis)' aria-label="Komposisi {{ $namaJenis }}: {{ $jumlah }} UMKM. Klik untuk rincian.">
                        <td>{{ $namaJenis }}</td>
                        <td class="num">{{ $jumlah }}</td>
                        <td class="num">{{ $fmt1($pctJenis) }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Top 5 prioritas --}}
<div class="card" id="top5Card">
    <h3>Top 5 prioritas saat ini</h3>
    <p class="sub">Dihitung langsung dari bobot yang sedang aktif. Ranking lengkap 1 sampai {{ $totalUmkm }} ada di bagian Ranking. Klik baris untuk melihat rincian kontribusi tiap kriteria.</p>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th class="ctr">Peringkat</th><th>Kode</th><th>Nama UMKM</th><th class="hide-m">Jenis usaha</th><th class="num">Skor akhir (V)</th></tr></thead>
            <tbody id="top5Body">
                @foreach($top5List as $i => $item)
                    <tr class="clickable{{ ($item['peringkat'] ?? $i + 1) === 1 ? ' top1' : '' }}" style="--i: {{ $i }}" data-detail-id="{{ $item['id'] }}" tabindex="0" title="Klik untuk lihat rincian">
                        <td class="ctr rankno">{{ $item['peringkat'] ?? $i + 1 }}</td>
                        <td class="kode">{{ $item['kode'] }}</td>
                        <td class="nm">{{ $item['nama'] }}</td>
                        <td class="hide-m">{{ strtoupper($item['jenis_usaha']) }}</td>
                        <td class="num"><div class="scorecell"><div class="bartrack" aria-hidden="true"><div class="barfill" style="--w: {{ number_format(max(0, min(100, $item['skor'] * 100)), 1, '.', '') }}%; --i: {{ $i }};"></div></div><span class="score">{{ number_format($item['skor'], 4, ',', '.') }}</span></div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Kartu rincian inline (pola Perhitungan + kolom % dari skor akhir):
     muncul saat baris Top 5 diklik --}}
<div class="card" id="detailCard" aria-live="polite">
    <h3>Detail UMKM: <span id="detailTitle">-</span></h3>
    <dl class="detail-meta">
        <div><dt>Kode &amp; nama usaha</dt><dd id="detailNama">-</dd></div>
        <div><dt>Jenis usaha</dt><dd id="detailJenis">-</dd></div>
        <div><dt>Marketplace</dt><dd id="detailMarketplace">-</dd></div>
        <div><dt>Tanggal daftar</dt><dd id="detailTanggal">-</dd></div>
        <div><dt>Peringkat &amp; skor akhir</dt><dd id="detailRankSkor">-</dd></div>
    </dl>
    <div class="detail-wrap">
        <table>
            <thead><tr><th>Kriteria</th><th class="num">Nilai mentah</th><th class="num">Nilai maks</th><th class="num">Nilai normalisasi (nilai/maks)</th><th class="num">Bobot</th><th class="num">Kontribusi (normalisasi × bobot)</th><th class="num">% dari skor akhir</th></tr></thead>
            <tbody id="detailGrid"></tbody>
        </table>
    </div>
    <div class="detail-total"><span>Total skor akhir</span><span class="tv" id="detailTotal">-</span></div>
    <p class="note-inline" id="detailFormula">-</p>
    <div class="btnrow">
        <button class="btn" id="btnTutupDetail" type="button">Tutup rincian</button>
        <button class="btn primary" id="btnKembaliTop5" type="button">Kembali ke Top 5</button>
    </div>
</div>

@include('partials.info-modal')

@push('scripts')
<script>
(function () {
  var DETAIL_DATA = @json($detailData ?? []);
  function fmtId(n, d) {
    var s = Number(n).toFixed(d == null ? 4 : d);
    return s.replace('.', ',');
  }
  /* Tampilan marketplace (ikut Perhitungan, uppercase). */
  function tampilMp(mp) {
    if (!mp || mp === '-') return '-';
    return String(mp).split(',').map(function (m) {
      m = m.trim();
      if (m === 'Lainnya') return 'YANG LAIN';
      if (m === 'Blibli') return 'BLIBLI.COM';
      return m.toUpperCase();
    }).join(', ');
  }
  /* Panel rincian UMKM (inline, pola Perhitungan): klik baris Top 5
     membuka kartu rincian di bawah tabel. Lebar bar kontribusi =
     kontribusi / bobot TERBESAR (ikut Perhitungan); kolom terakhir =
     kontribusi / skor akhir (persen dari V). */
  function bukaDetail(id) {
    var d = DETAIL_DATA[id];
    var card = document.getElementById('detailCard');
    if (!d || !card) return;
    document.getElementById('detailTitle').textContent = d.kode + ': ' + d.nama;
    document.getElementById('detailNama').textContent = d.kode + ' ' + d.nama;
    document.getElementById('detailJenis').textContent = d.jenis || '-';
    document.getElementById('detailMarketplace').textContent = tampilMp(d.marketplace);
    document.getElementById('detailTanggal').textContent = d.tanggal || '-';
    document.getElementById('detailRankSkor').textContent = 'Peringkat ' + d.peringkat + ' • ' + fmtId(d.skor);
    var maksBobot = 0;
    d.baris.forEach(function (r) { if (r.bobot > maksBobot) maksBobot = r.bobot; });
    document.getElementById('detailGrid').innerHTML = d.baris.map(function (r, j) {
      var pct = maksBobot > 0 ? Math.max(0, Math.min(100, r.kontribusi / maksBobot * 100)) : 0;
      var pctV = d.skor > 0 ? Math.max(0, Math.min(100, r.kontribusi / d.skor * 100)) : 0;
      return '<tr><td><span class="kode">' + r.kode + '</span> ' + r.nama + '</td>' +
        '<td class="num">' + r.mentah + '</td>' +
        '<td class="num">' + r.maks + '</td>' +
        '<td class="num">' + fmtId(r.ternormalisasi) + ' <span class="small">(' + r.mentah + '/' + r.maks + ')</span></td>' +
        '<td class="num">' + fmtId(r.bobot) + '</td>' +
        '<td class="num"><div class="contrib-cell"><div class="contrib-track" aria-hidden="true"><div class="contrib-fill" style="--w:' + pct.toFixed(1) + '%;--i:' + j + '"></div></div><span>' + fmtId(r.kontribusi) + '</span></div></td>' +
        '<td class="num">' + pctV.toFixed(1).replace('.', ',') + '%</td></tr>';
    }).join('');
    document.getElementById('detailTotal').textContent = fmtId(d.skor);
    document.getElementById('detailFormula').textContent = 'V = ' + d.baris.map(function (r) { return fmtId(r.bobot) + ' × ' + fmtId(r.ternormalisasi); }).join(' + ') + ' = ' + fmtId(d.skor);
    document.querySelectorAll('#top5Body tr').forEach(function (tr) { tr.classList.remove('selected'); });
    var trAktif = document.querySelector('#top5Body tr[data-detail-id="' + id + '"]');
    if (trAktif) trAktif.classList.add('selected');
    card.classList.add('open');
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  function tutupDetail() {
    var card = document.getElementById('detailCard');
    if (card) card.classList.remove('open');
    document.querySelectorAll('#top5Body tr').forEach(function (tr) { tr.classList.remove('selected'); });
  }
  document.querySelectorAll('#top5Body tr[data-detail-id]').forEach(function (tr) {
    tr.addEventListener('click', function () { bukaDetail(tr.getAttribute('data-detail-id')); });
    tr.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); bukaDetail(tr.getAttribute('data-detail-id')); }
    });
  });
  var btnTutup = document.getElementById('btnTutupDetail');
  if (btnTutup) btnTutup.addEventListener('click', tutupDetail);
  var btnKembali = document.getElementById('btnKembaliTop5');
  if (btnKembali) btnKembali.addEventListener('click', function () {
    tutupDetail();
    var card = document.getElementById('top5Card');
    if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') tutupDetail();
  });
})();
</script>
@endpush

@endsection
