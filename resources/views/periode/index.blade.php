@extends('layouts.app')

@section('title', 'Riwayat Periode')

@section('content')
@php $isAdmin = auth()->user() && auth()->user()->role === 'admin'; @endphp

<div class="page-head">
    <div>
        <h1>Riwayat Periode</h1>
        <p>History hasil perhitungan per tahun. Setiap periode menyimpan data UMKM, bobot AHP, dan ranking SAW-nya sendiri — data tahun lalu tidak tertimpa saat periode baru dibuat.</p>
    </div>
</div>

<div class="card">
    <h2>Perbandingan antar periode</h2>
    <p class="sub">Satu baris untuk satu tahun. Klik "Lihat" untuk membuka ranking lengkap periode itu (read-only).</p>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th>Periode</th><th class="num">UMKM</th><th class="num">Rata-rata SAW</th><th class="num">Layak</th><th>Peringkat 1</th><th class="num">Skor</th><th class="num">CR AHP</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($periodes as $p)
                    @php $r = $p->ringkasan_data; @endphp
                    <tr>
                        <td><strong>{{ $r['nama'] }}</strong></td>
                        <td class="num">{{ $r['jumlah_umkm'] }}</td>
                        <td class="num">{{ number_format($r['rata_saw'], 4, ',', '.') }}</td>
                        <td class="num">{{ $r['layak'] }}</td>
                        <td>{{ $r['rank1_kode'] }} {{ $r['rank1_nama'] }}</td>
                        <td class="num">{{ number_format($r['rank1_skor'], 4, ',', '.') }}</td>
                        <td class="num">{{ $r['cr'] !== null ? number_format($r['cr'], 4, ',', '.') : '-' }}</td>
                        <td>
                            @if($p->aktif)
                                <span class="status"><span class="dot dot-green"></span>Aktif</span>
                            @else
                                <span class="status"><span class="dot dot-neutral"></span>Arsip</span>
                            @endif
                        </td>
                        <td style="white-space: nowrap;">
                            <a class="btn small" href="{{ route('periode.show', $p) }}">Lihat</a>
                            @if($isAdmin && ! $p->aktif)
                                <form method="POST" action="{{ route('periode.aktifkan', $p) }}" style="display: inline;">
                                    @csrf
                                    <button class="btn small" type="submit" data-confirm="Periode {{ $p->tahun }} akan dijadikan periode aktif. Semua halaman (Dashboard, Kriteria, Alternatif, Matriks, AHP, Perhitungan, Ranking) akan menampilkan data periode {{ $p->tahun }}. Data periode sebelumnya tidak hilang — tetap bisa dilihat di Riwayat." data-confirm-title="Aktifkan Periode {{ $p->tahun }}?" data-confirm-label="Ya, aktifkan">Aktifkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9">Belum ada periode.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="note-inline">Cara kerja: periode aktif adalah periode yang datanya tampil di semua halaman. Mengganti periode aktif tidak menghapus apa pun — periode lama tetap tersimpan di tabel ini beserta rankingnya.</p>
</div>

@if($isAdmin)
<div class="card" id="formPeriodeCard">
    <h2>Buat periode tahun baru</h2>
    <p class="sub">Periode dibuat setahun sekali. "Salin dari periode" menyalin seluruh data periode sumber (kriteria, perbandingan AHP, UMKM, matriks, hasil) sebagai titik awal — data sumber tetap utuh. Tanpa disalin, periode baru mulai kosong.</p>
    <form method="POST" action="{{ route('periode.store') }}">
        @csrf
        <div class="form-grid">
            <div>
                <label for="tahun">Tahun *</label>
                <input type="number" id="tahun" name="tahun" min="2000" max="2100" value="{{ old('tahun', date('Y') + 1) }}" required>
                @error('tahun')<p class="input-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="nama">Nama periode</label>
                <input type="text" id="nama" name="nama" maxlength="255" value="{{ old('nama') }}" placeholder="Contoh: Periode 2027">
                @error('nama')<p class="input-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="salin_dari">Salin dari periode</label>
                <select id="salin_dari" name="salin_dari">
                    <option value="">— Mulai kosong —</option>
                    @foreach($periodes as $p)
                        <option value="{{ $p->id }}" {{ old('salin_dari') == $p->id ? 'selected' : '' }}>{{ $p->nama ?: 'Periode '.$p->tahun }} ({{ $p->ringkasan_data['jumlah_umkm'] }} UMKM)</option>
                    @endforeach
                </select>
                @error('salin_dari')<p class="input-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label>&nbsp;</label>
                <label class="check"><input type="checkbox" name="jadikan_aktif" value="1" {{ old('jadikan_aktif') ? 'checked' : '' }}> Jadikan periode aktif setelah dibuat</label>
            </div>
        </div>
        <div class="form-actions">
            <button class="btn primary" type="submit">Buat periode</button>
        </div>
    </form>
</div>
@else
<div class="card">
    <p class="rolenote">Role Manager: riwayat periode hanya bisa dilihat. Membuat periode baru dan mengganti periode aktif hanya bisa dilakukan Admin.</p>
</div>
@endif
@endsection
