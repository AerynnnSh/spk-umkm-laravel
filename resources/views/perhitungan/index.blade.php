@extends('layouts.app')

@section('title', 'Perhitungan')

@section('content')
@php
    $maksList = $maks ?? $maxValues ?? [];
    $bobotAktif = [];
    $bagiText = [];
    foreach (($kriterias ?? []) as $i => $k) {
        $kodeK = is_array($k) ? $k['kode'] : $k->kode;
        $bobotAktif[] = $kodeK . ' = ' . number_format(is_array($k) ? ($k['bobot'] ?? 0) : ($k->bobot ?? 0), 4, ',', '.');
        $m = $maksList[$i] ?? 0;
        $mTampil = ($m == (int) $m) ? (int) $m : number_format($m, 4, ',', '.');
        $bagiText[] = $kodeK . ' ÷ ' . $mTampil;
    }
    // Data row-pop tabel ranking (Space: #rowPop): R per kriteria,
    // 2 desimal koma, dari data ranking yang sama.
    $rankPop = [];
    foreach (($ranking ?? []) as $row) {
        $rows = [];
        foreach (($kriterias ?? []) as $k) {
            $kk = is_array($k) ? $k['kode'] : $k->kode;
            $kn = is_array($k) ? $k['nama'] : $k->nama;
            $rows[] = ['k' => $kk . ' ' . $kn, 'v' => number_format($row['nilai_ternormalisasi'][$kk] ?? 0, 2, ',', '.')];
        }
        $rankPop[$row['kode']] = [
            'kode' => $row['kode'],
            'nama' => $row['nama'],
            'peringkat' => $row['peringkat'] ?? null,
            'skor' => number_format($row['skor'] ?? 0, 4, ',', '.'),
            'rows' => $rows,
        ];
    }
    // Nilai mentah per UMKM per kriteria (untuk popup sel heatmap),
    // dicari lewat kode UMKM (bukan urutan baris).
    $mentahByKode = [];
    foreach (($matriksX ?? []) as $mx) {
        $mentahByKode[is_array($mx) ? ($mx['kode'] ?? '') : $mx->kode] = is_array($mx) ? ($mx['nilai'] ?? []) : $mx->nilai;
    }
@endphp

{{-- Langkah 1: normalisasi (R) --}}
<div class="card">
    <h2>Perhitungan, langkah 1: normalisasi (R)</h2>
    <p class="sub">Setiap nilai dinormalisasi terhadap kriterianya: {{ implode(', ', $bagiText) }}. Hasilnya selalu antara 0 dan 1. Bobot aktif saat ini: <span class="num">{{ implode(', ', $bobotAktif) }}</span></p>
    <div class="toolbar">
        <div class="search"><input type="search" id="cariNorm" placeholder="Cari nama usaha atau kode" aria-label="Cari di tabel normalisasi"></div>
    </div>
    <div class="tblwrap">
        <table>
            <thead><tr><th>Kode</th><th class="hide-m">Nama usaha</th>@foreach(($kriterias ?? []) as $k)<th class="num">R{{ $loop->iteration }}</th>@endforeach</tr></thead>
            <tbody id="normBody">
                @foreach(($matriksR ?? $ternormalisasi ?? []) as $row)
                    <tr>
                        <td class="kode">{{ is_array($row) ? ($row['kode'] ?? '') : $row->kode }}</td>
                        <td class="nm hide-m">{{ is_array($row) ? ($row['nama'] ?? '') : $row->nama }}</td>
                        @foreach((is_array($row) ? ($row['nilai'] ?? []) : $row->nilai) as $v)<td class="num">{{ number_format($v, 4, ',', '.') }}</td>@endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Langkah 2: ranking / skor akhir --}}
<div class="card" id="rankingCard">
    <h2>Ranking, langkah 2: skor akhir</h2>
    <p class="sub">Skor V = jumlah dari (R × W), diurutkan dari tertinggi ke terendah. Status Layak berarti skor mencapai 0,70 atau lebih. Klik barisnya untuk melihat kontribusi tiap kriteria sebelum memutuskan urutan pembinaan.</p>
    <p class="hint">Klik baris untuk lihat rincian</p>
    <div class="toolbar">
        <div class="search"><input type="search" id="cariRank" placeholder="Cari nama usaha atau kode" aria-label="Cari di ranking"></div>
        <div class="spacer"></div>
        <a class="btn" href="{{ route('prioritas.index') }}">Prioritas Pembinaan</a>
        <a class="btn" href="{{ route('perhitungan.exportCsv') }}">Unduh ranking (CSV)</a>
    </div>
    <div class="tblwrap">
        <table>
            <thead><tr><th class="ctr">Peringkat</th><th class="hide-m">Kode</th><th>Nama UMKM</th><th class="hide-m">Jenis</th>@foreach(($kriterias ?? []) as $k)<th class="num hide-m" title="R{{ $loop->iteration }}: {{ is_array($k) ? ($k['nama'] ?? '') : $k->nama }} (ternormalisasi)">{{ is_array($k) ? $k['kode'] : $k->kode }}</th>@endforeach<th>Status</th><th class="num">Skor akhir (V)</th><th class="ctr">Detail</th></tr></thead>
            <tbody id="rankBody">
                @foreach(($ranking ?? []) as $idx => $row)
                    @php
                        $skor = is_array($row) ? ($row['skor'] ?? $row['nilai'] ?? 0) : ($row->skor ?? $row->nilai ?? 0);
                        $rVals = is_array($row) ? ($row['nilai_ternormalisasi'] ?? []) : ($row->nilai_ternormalisasi ?? []);
                        $peringkat = is_array($row) ? ($row['peringkat'] ?? $row['rank'] ?? $idx + 1) : ($row->peringkat ?? $idx + 1);
                        $rowId = is_array($row) ? ($row['id'] ?? $row['kode']) : $row->id;
                        $rowKode = is_array($row) ? ($row['kode'] ?? '') : $row->kode;
                        $rowNama = is_array($row) ? ($row['nama'] ?? '') : $row->nama;
                        $rowJenis = is_array($row) ? ($row['jenis_usaha'] ?? '-') : ($row->jenis_usaha ?? '-');
                        $layak = $skor >= 0.70;
                    @endphp
                    <tr class="clickable{{ $peringkat == 1 ? ' top1' : '' }}" style="--i: {{ min($idx, 18) }}" data-kode="{{ $rowKode }}" data-detail-id="{{ $rowId }}" tabindex="0" title="Klik untuk lihat rincian">
                        <td class="ctr rankno">{{ $peringkat }}</td>
                        <td class="kode hide-m">{{ $rowKode }}</td>
                        <td class="nm">{{ $rowNama }}</td>
                        <td class="hide-m">{{ strtoupper($rowJenis) }}</td>
                        @foreach(($kriterias ?? []) as $k)
                            @php $kk = is_array($k) ? $k['kode'] : $k->kode; @endphp
                            <td class="num hide-m">{{ number_format($rVals[$kk] ?? 0, 2, ',', '.') }}</td>
                        @endforeach
                        <td><span class="status"><span class="dot-status {{ $layak ? 'ok' : 'warn' }}" aria-hidden="true"></span><span class="hide-m">{{ $layak ? 'Layak' : 'Perlu pembinaan' }}</span></span></td>
                        <td class="num score">{{ number_format($skor, 4, ',', '.') }}</td>
                        <td class="ctr"><button class="btn small btn-detail" type="button" data-detail-id="{{ $rowId }}">Lihat Detail</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Kartu rincian inline (tersembunyi sampai baris diklik) --}}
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
            <thead><tr><th>Kriteria</th><th class="num">Nilai mentah</th><th class="num">Nilai maks</th><th class="num">Nilai normalisasi (nilai/maks)</th><th class="num">Bobot</th><th class="num">Kontribusi (normalisasi × bobot)</th></tr></thead>
            <tbody id="detailGrid"></tbody>
        </table>
    </div>
    <div class="detail-total"><span>Total skor akhir</span><span class="tv" id="detailTotal">-</span></div>
    <p class="note-inline" id="detailFormula">-</p>
    <div class="btnrow">
        <button class="btn" id="btnTutupDetail" type="button">Tutup rincian</button>
        <button class="btn primary" id="btnKembaliRanking" type="button">Kembali ke ranking</button>
    </div>
</div>

<div class="viz-grid">
    {{-- Heatmap 10 besar --}}
    <div class="card" id="heatmapCard">
        <h3>Di kriteria mana tiap UMKM kuat atau lemah?</h3>
        <p class="sub">Setiap sel adalah nilai ternormalisasi (R) 10 UMKM teratas pada tiap kriteria. Sel biru tua berarti nilainya mendekati maksimum kriterianya, sel pucat berarti jauh di bawahnya. Cari kolom yang pucat pada UMKM peringkat atas: di kriteria itulah pembinaan paling dibutuhkan.</p>
        <p class="hint">Klik sel untuk rincian nilai R-nya.</p>
        <div class="tblwrap flat">
            <table>
                <thead><tr><th class="ctr">Rank</th><th>UMKM</th>@foreach(($kriterias ?? []) as $k)<th class="num">{{ is_array($k) ? $k['kode'] : $k->kode }}<br>{{ is_array($k) ? ($k['nama'] ?? '') : $k->nama }}</th>@endforeach<th class="num">Skor SAW</th></tr></thead>
                <tbody>
                    @foreach(($heatmap ?? []) as $row)
                        <tr>
                            <td class="ctr rankno">{{ $loop->iteration }}</td>
                            <td><span class="kode">{{ is_array($row) ? ($row['kode'] ?? '') : $row->kode }}</span> <span class="nm">{{ is_array($row) ? ($row['nama'] ?? '') : $row->nama }}</span></td>
                            @foreach((is_array($row) ? ($row['nilai'] ?? []) : $row->nilai) as $j => $v)
                                @php
                                    $kHm = $kriterias[$j] ?? null;
                                    $kkHm = is_array($kHm) ? ($kHm['kode'] ?? '') : ($kHm->kode ?? '');
                                    $knHm = is_array($kHm) ? ($kHm['nama'] ?? '') : ($kHm->nama ?? '');
                                    $kodeHm = is_array($row) ? ($row['kode'] ?? '') : $row->kode;
                                    $namaHm = is_array($row) ? ($row['nama'] ?? '') : $row->nama;
                                    $mentahHm = $mentahByKode[$kodeHm][$j] ?? 0;
                                    $maksHm = $maksList[$j] ?? 0;
                                    $alpha = $v <= 0 ? 0.03 : 0.08 + $v * 0.87;
                                @endphp
                                <td class="hm-cell" role="button" tabindex="0" data-umkm="{{ $kodeHm }} {{ $namaHm }}" data-kriteria="{{ $kkHm }} {{ $knHm }}" data-r="{{ number_format($v, 4, '.', '') }}" data-mentah="{{ $mentahHm }}" data-maks="{{ $maksHm }}" title="Klik untuk rincian" style="background: rgba(37, 99, 235, {{ number_format($alpha, 2, '.', '') }}); color: {{ $v >= 0.55 ? '#FFFFFF' : '#0F1B3D' }};">{{ number_format($v, 2, ',', '.') }}</td>
                            @endforeach
                            <td class="num score">{{ number_format(($ranking[$loop->index]['skor'] ?? 0), 4, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="hm-legend" aria-hidden="true"><span>Rendah (0,00)</span><span class="hm-grad"></span><span>Tinggi (1,00)</span></div>
    </div>

    {{-- Grafik Top 10 --}}
    <div class="card" id="chartCard">
        <h3>Seberapa jauh jarak skor antar 10 besar?</h3>
        <p class="hint">Klik bar untuk lihat rincian</p>
        <div id="chartTop10">
            @foreach(($top10 ?? []) as $idx => $item)
                @php
                    $skor = is_array($item) ? ($item['skor'] ?? $item['nilai'] ?? 0) : ($item->skor ?? $item->nilai ?? 0);
                    $label = (is_array($item) ? ($item['kode'] ?? '') : $item->kode) . ' ' . (is_array($item) ? ($item['nama'] ?? '') : $item->nama);
                    $peringkat = is_array($item) ? ($item['peringkat'] ?? $idx + 1) : ($item->peringkat ?? $idx + 1);
                    $idItem = is_array($item) ? ($item['id'] ?? $idx) : ($item->id ?? $idx);
                @endphp
                <span class="chart-name" title="{{ $label }}">{{ $label }}</span>
                <span class="chart-track" role="button" tabindex="0" data-detail-id="{{ $idItem }}" title="Klik untuk lihat rincian {{ $label }}" aria-label="Lihat rincian {{ $label }}"><span class="chart-fill{{ $peringkat == 1 ? ' top1' : '' }}" aria-hidden="true" style="--w: {{ number_format(max(0, min(100, $skor * 100)), 1, '.', '') }}%; --i: {{ $idx }};"></span></span>
                <span class="chart-val">{{ number_format($skor, 4, ',', '.') }}</span>
            @endforeach
        </div>
    </div>
</div>

@include('partials.info-modal')

@push('scripts')
<script>
(function () {
  /* Data row-pop tabel ranking (Space: #rowPop). */
  window.RANK_POP = @json($rankPop);
  var DETAIL_DATA = @json($detailData ?? []);
  function fmtId(n, d) {
    var s = Number(n).toFixed(d == null ? 4 : d);
    return s.replace('.', ',');
  }
  /* Tampilan marketplace (ikut Space, uppercase). */
  function tampilMp(mp) {
    if (!mp || mp === '-') return '-';
    return String(mp).split(',').map(function (m) {
      m = m.trim();
      if (m === 'Lainnya') return 'YANG LAIN';
      if (m === 'Blibli') return 'BLIBLI.COM';
      return m.toUpperCase();
    }).join(', ');
  }
  /* Filter tabel normalisasi / ranking berdasarkan kode/nama. */
  function pasangFilter(idInput, idBody) {
    var input = document.getElementById(idInput);
    var body = document.getElementById(idBody);
    if (!input || !body) return;
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase();
      body.querySelectorAll('tr').forEach(function (tr) {
        tr.style.display = !q || tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
      });
    });
  }
  pasangFilter('cariNorm', 'normBody');
  pasangFilter('cariRank', 'rankBody');
  /* Panel rincian UMKM (inline, seperti Space): klik baris atau tombol
     Lihat Detail membuka kartu rincian di bawah tabel ranking.
     Lebar bar kontribusi = kontribusi / bobot TERBESAR (ikut Space). */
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
      return '<tr><td><span class="kode">' + r.kode + '</span> ' + r.nama + '</td>' +
        '<td class="num">' + r.mentah + '</td>' +
        '<td class="num">' + r.maks + '</td>' +
        '<td class="num">' + fmtId(r.ternormalisasi) + ' <span class="small">(' + r.mentah + '/' + r.maks + ')</span></td>' +
        '<td class="num">' + fmtId(r.bobot) + '</td>' +
        '<td class="num"><div class="contrib-cell"><div class="contrib-track" aria-hidden="true"><div class="contrib-fill" style="--w:' + pct.toFixed(1) + '%;--i:' + j + '"></div></div><span>' + fmtId(r.kontribusi) + '</span></div></td></tr>';
    }).join('');
    document.getElementById('detailTotal').textContent = fmtId(d.skor);
    document.getElementById('detailFormula').textContent = 'V = ' + d.baris.map(function (r) { return fmtId(r.bobot) + ' × ' + fmtId(r.ternormalisasi); }).join(' + ') + ' = ' + fmtId(d.skor);
    document.querySelectorAll('#rankBody tr').forEach(function (tr) { tr.classList.remove('selected'); });
    var trAktif = document.querySelector('#rankBody tr[data-detail-id="' + id + '"]');
    if (trAktif) trAktif.classList.add('selected');
    card.classList.add('open');
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  function tutupDetail() {
    var card = document.getElementById('detailCard');
    if (card) card.classList.remove('open');
    document.querySelectorAll('#rankBody tr').forEach(function (tr) { tr.classList.remove('selected'); });
  }
  document.querySelectorAll('#rankBody tr[data-detail-id]').forEach(function (tr) {
    tr.addEventListener('click', function (ev) {
      if (ev.target.closest('button')) return;
      bukaDetail(tr.getAttribute('data-detail-id'));
    });
    tr.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); bukaDetail(tr.getAttribute('data-detail-id')); }
    });
  });
  document.querySelectorAll('button[data-detail-id]').forEach(function (btn) {
    btn.addEventListener('click', function (ev) {
      ev.stopPropagation();
      bukaDetail(btn.getAttribute('data-detail-id'));
    });
  });
  /* Grafik Top 10: klik bar (atau Enter/Space) membuka kartu rincian
     yang sama dengan klik baris ranking. */
  document.querySelectorAll('#chartTop10 .chart-track[data-detail-id]').forEach(function (bar) {
    bar.addEventListener('click', function () { bukaDetail(bar.getAttribute('data-detail-id')); });
    bar.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); bukaDetail(bar.getAttribute('data-detail-id')); }
    });
  });
  /* Heatmap: klik sel (atau Enter/Space) membuka popup rincian sel —
     UMKM, kriteria, nilai mentah, nilai maks, nilai R, persen dari maks. */
  function fmtBilangan(x) {
    var n = parseFloat(x);
    if (isNaN(n)) return '-';
    if (Number.isInteger(n)) return String(n);
    return n.toFixed(2).replace('.', ',');
  }
  document.querySelectorAll('td.hm-cell[data-r]').forEach(function (sel) {
    function bukaPopSel() {
      if (!window.SpkInfo) return;
      var r = parseFloat(sel.getAttribute('data-r')) || 0;
      var mentah = sel.getAttribute('data-mentah');
      var maks = sel.getAttribute('data-maks');
      var pct = Math.max(0, Math.min(100, r * 100));
      window.SpkInfo.open(
        'Rincian sel heatmap',
        sel.getAttribute('data-umkm') + ' — ' + sel.getAttribute('data-kriteria') + '. Nilai R = nilai mentah ÷ nilai maks; makin dekat 100% makin kuat di kriteria ini.',
        [
          ['UMKM', sel.getAttribute('data-umkm')],
          ['Kriteria', sel.getAttribute('data-kriteria')],
          ['Nilai mentah', fmtBilangan(mentah)],
          ['Nilai maks kriteria', fmtBilangan(maks)],
          ['Nilai R', fmtId(r)],
          ['Persen dari maksimum', pct.toFixed(1).replace('.', ',') + '%'],
        ]
      );
    }
    sel.addEventListener('click', bukaPopSel);
    sel.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); bukaPopSel(); }
    });
  });
  var btnTutup = document.getElementById('btnTutupDetail');
  if (btnTutup) btnTutup.addEventListener('click', tutupDetail);
  var btnKembali = document.getElementById('btnKembaliRanking');
  if (btnKembali) btnKembali.addEventListener('click', function () {
    tutupDetail();
    var card = document.getElementById('rankingCard');
    if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
  /* Tab Ranking = view perhitungan yang sama, di-scroll ke #rankingCard. */
  @if(!empty($autoScrollRanking ?? false))
    var rc = document.getElementById('rankingCard');
    if (rc) rc.scrollIntoView({ block: 'start' });
  @endif
})();
</script>
@endpush
@endsection
