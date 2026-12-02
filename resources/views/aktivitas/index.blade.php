@extends('layouts.app')

@section('title', 'Riwayat Aktivitas')

@section('content')
<div class="page-head">
    <div>
        <h1>Riwayat Aktivitas</h1>
        <p>Catatan perubahan data (tambah, ubah, hapus) di semua fitur: siapa pelakunya, kapan, dan nilai lama menjadi nilai baru berapa. Halaman ini hanya bisa dilihat Admin.</p>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('aktivitas.index') }}">
        <div class="form-grid">
            <div>
                <label for="fitur">Fitur</label>
                <select id="fitur" name="fitur">
                    <option value="">— Semua fitur —</option>
                    @foreach($fiturList as $f)
                        <option value="{{ $f }}" {{ $filter['fitur'] === $f ? 'selected' : '' }}>{{ $f }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="aksi">Aksi</label>
                <select id="aksi" name="aksi">
                    <option value="">— Semua aksi —</option>
                    @foreach($aksiList as $a)
                        <option value="{{ $a }}" {{ $filter['aksi'] === $a ? 'selected' : '' }}>{{ ucfirst($a) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="periode">Periode</label>
                <select id="periode" name="periode">
                    <option value="">— Semua periode —</option>
                    @foreach($periodes as $p)
                        <option value="{{ $p->id }}" {{ $filter['periode'] === (string) $p->id ? 'selected' : '' }}>Periode {{ $p->tahun }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="q">Cari</label>
                <input type="search" id="q" name="q" value="{{ $filter['q'] }}" placeholder="Nama pelaku atau isi perubahan">
            </div>
        </div>
        <div class="form-actions">
            <button class="btn primary" type="submit">Tampilkan</button>
            <a class="btn" href="{{ route('aktivitas.index') }}">Reset filter</a>
        </div>
    </form>
</div>

<div class="card">
    <h2>Aktivitas terbaru</h2>
    <p class="sub">Diurutkan dari yang terbaru. Nilai lama → nilai baru ada di kolom Perubahan (maksimal 5 baris; selengkapnya tersimpan di database).</p>
    <div class="tblwrap flat">
        <table>
            <thead><tr><th>Waktu</th><th>Pelaku</th><th>Aksi</th><th>Fitur</th><th>Perubahan</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td style="white-space: nowrap;">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $log->user_name }} <span class="sub">({{ $log->user?->role === 'admin' ? 'Admin' : 'Manager' }})</span></td>
                        <td>
                            @if($log->aksi === 'tambah')
                                <span class="status"><span class="dot dot-green"></span>Tambah</span>
                            @elseif($log->aksi === 'hapus')
                                <span class="status"><span class="dot dot-neutral"></span>Hapus</span>
                            @else
                                <span class="status"><span class="dot dot-neutral"></span>Ubah</span>
                            @endif
                        </td>
                        <td>{{ $log->fitur }}</td>
                        <td>
                            {{ $log->deskripsi }}
                            @if(! empty($log->perubahan))
                                <br>
                                <small>
                                    @foreach(array_slice($log->perubahan, 0, 5, true) as $field => $nilai)
                                        {{ $field }}: {{ \App\Models\ActivityLog::formatNilai($nilai[0] ?? null) }} → {{ \App\Models\ActivityLog::formatNilai($nilai[1] ?? null) }}@if(! $loop->last); @endif
                                    @endforeach
                                    @if(count($log->perubahan) > 5)
                                        ; +{{ count($log->perubahan) - 5 }} lagi
                                    @endif
                                </small>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada aktivitas yang tercatat. Log mulai tercatat setelah ada perubahan data (tambah, ubah, atau hapus) — perubahan yang terjadi sebelum fitur ini dipasang tidak tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links('pagination.simple') }}
    <p class="note-inline">Yang tidak tercatat di sini: membuka halaman, login/logout, dan hitung ulang skor otomatis. Salin periode, reset data, simpan AHP, dan simpan matriks tercatat sebagai satu baris ringkasan — bukan ratusan baris.</p>
</div>
@endsection
