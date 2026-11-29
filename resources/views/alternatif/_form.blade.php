@php
    $mp = old('marketplace', isset($alternatif) && is_array($alternatif->marketplace) ? $alternatif->marketplace : (isset($alternatif) && $alternatif->marketplace ? (is_string($alternatif->marketplace) ? json_decode($alternatif->marketplace, true) ?? [] : $alternatif->marketplace) : []));
    $mpLainnya = old('marketplace_lainnya', isset($alternatif) ? ($alternatif->marketplace_lainnya ?? '') : '');
    $jenisVal = old('jenis_usaha', $alternatif->jenis_usaha ?? 'KULINER');
    $jenisList = ['KULINER','PERTANIAN','JASA','FASHION','PERDAGANGAN','PETERNAKAN','CRAFT'];
    $isLainnya = !in_array($jenisVal, $jenisList) && $jenisVal !== '';
    // Tanggal tampil tt/bb/tttt (Space). old() bisa berisi Y-m-d hasil
    // konversi controller saat validasi gagal di field lain.
    $tglVal = old('tanggal_daftar', isset($alternatif->tanggal_daftar) ? \Carbon\Carbon::parse($alternatif->tanggal_daftar)->format('d/m/Y') : '');
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $tglVal, $m)) {
        $tglVal = $m[3] . '/' . $m[2] . '/' . $m[1];
    }
    // Nasabah: string BRI/BANK LAIN/BELUM (Space). Data lama boolean
    // dipetakan (true/1 = BRI, false/0 = BELUM) agar form edit lama tetap tampil.
    // (Closure tanpa `use ($alternatif)`: di halaman Tambah, $alternatif
    // tidak dikirim controller, dan `use` atas variabel tak terdefinisi
    // melempar ErrorException "Undefined variable $alternatif".)
    $nasabahNorm = function ($v) {
        if (is_bool($v) || $v === 1 || $v === 0 || $v === '1' || $v === '0') return $v ? 'BRI' : 'BELUM';
        $s = strtoupper((string) $v);
        return in_array($s, ['BRI', 'BANK LAIN', 'BELUM'], true) ? $s : 'BELUM';
    };
    $simpananVal = $nasabahNorm(old('nasabah_simpanan', isset($alternatif) ? $alternatif->nasabah_simpanan : 'BELUM'));
    $pinjamanVal = $nasabahNorm(old('nasabah_pinjaman', isset($alternatif) ? $alternatif->nasabah_pinjaman : 'BELUM'));
    $fbVal = (string) old('facebook', isset($alternatif) ? ($alternatif->facebook ? '1' : '0') : '0');
    $igVal = (string) old('instagram', isset($alternatif) ? ($alternatif->instagram ? '1' : '0') : '0');
@endphp
<div class="form-grid">
    <div class="field">
        <label for="kode">Kode UMKM (wajib unik, contoh A61)</label>
        <input type="text" id="kode" name="kode" value="{{ old('kode', $alternatif->kode ?? '') }}" required maxlength="10" class="{{ $errors->has('kode') ? 'input-error' : '' }}">
        @error('kode')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="nama">Nama usaha</label>
        <input type="text" id="nama" name="nama" value="{{ old('nama', $alternatif->nama ?? '') }}" required class="{{ $errors->has('nama') ? 'input-error' : '' }}">
        @error('nama')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="tanggal_daftar">Tanggal daftar (tt/bb/tttt)</label>
        <input type="text" id="tanggal_daftar" name="tanggal_daftar" value="{{ $tglVal }}" placeholder="01/12/2026" class="{{ $errors->has('tanggal_daftar') ? 'input-error' : '' }}">
        @error('tanggal_daftar')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="jenis_usaha">Jenis usaha</label>
        <select id="jenis_usaha" name="jenis_usaha" required>
            @foreach($jenisList as $j)
                <option value="{{ $j }}" {{ $jenisVal === $j ? 'selected' : '' }}>{{ $j }}</option>
            @endforeach
            <option value="LAINNYA" {{ $isLainnya ? 'selected' : '' }}>LAINNYA</option>
        </select>
        <div id="jenis_usaha_lainnya_wrap" {{ $isLainnya ? '' : 'hidden' }} style="margin-top:8px">
            <label for="jenis_usaha_lainnya">Tulis jenis usaha</label>
            <input type="text" id="jenis_usaha_lainnya" name="jenis_usaha_lainnya" value="{{ old('jenis_usaha_lainnya', $isLainnya ? $jenisVal : '') }}" placeholder="Contoh: KESEHATAN">
            @error('jenis_usaha_lainnya')<p class="error-text">{{ $message }}</p>@enderror
        </div>
        @error('jenis_usaha')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="legalitas">Legalitas usaha</label>
        <select id="legalitas" name="legalitas">
            @foreach(['BELUM','IJIN USAHA','NPWP','IRT','HALAL'] as $l)
                <option value="{{ $l }}" {{ old('legalitas', $alternatif->legalitas ?? 'BELUM') === $l ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>
        @error('legalitas')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="jumlah_karyawan">Jumlah karyawan</label>
        <input type="number" id="jumlah_karyawan" name="jumlah_karyawan" min="0" step="1" value="{{ old('jumlah_karyawan', $alternatif->jumlah_karyawan ?? 0) }}" class="{{ $errors->has('jumlah_karyawan') ? 'input-error' : '' }}">
        @error('jumlah_karyawan')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="rantai_usaha">Rantai usaha</label>
        <select id="rantai_usaha" name="rantai_usaha">
            @foreach(['PRODUKSI','SUPPLIER','RESELLER','LAINNYA'] as $r)
                <option value="{{ $r }}" {{ old('rantai_usaha', $alternatif->rantai_usaha ?? 'PRODUKSI') === $r ? 'selected' : '' }}>{{ $r }}</option>
            @endforeach
        </select>
        @error('rantai_usaha')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="facebook">Facebook</label>
        <select id="facebook" name="facebook">
            <option value="1" {{ $fbVal === '1' ? 'selected' : '' }}>Ada</option>
            <option value="0" {{ $fbVal === '0' ? 'selected' : '' }}>Tidak ada</option>
        </select>
        @error('facebook')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="instagram">Instagram</label>
        <select id="instagram" name="instagram">
            <option value="1" {{ $igVal === '1' ? 'selected' : '' }}>Ada</option>
            <option value="0" {{ $igVal === '0' ? 'selected' : '' }}>Tidak ada</option>
        </select>
        @error('instagram')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field" style="grid-column:1 / -1">
        <span class="mp-title" id="mpTitle">Marketplace (boleh pilih lebih dari satu)</span>
        <div class="mp-group" role="group" aria-labelledby="mpTitle">
            @foreach(($marketplacePilihan ?? ['Shopee','Tokopedia','TikTok Shop','Lazada','Bukalapak','Blibli']) as $m)
                <label class="mp-check"><input type="checkbox" name="marketplace[]" value="{{ $m }}" {{ in_array($m, (array) $mp) ? 'checked' : '' }}> {{ $m }}</label>
            @endforeach
            <label class="mp-check"><input type="checkbox" id="marketplace_lainnya_check" name="marketplace_lainnya_check" value="1" {{ $mpLainnya ? 'checked' : '' }}> Lainnya</label>
        </div>
        <div id="marketplace_lainnya_wrap" {{ $mpLainnya ? '' : 'hidden' }} style="margin-top:8px">
            <label for="marketplace_lainnya">Nama marketplace lain (pisahkan dengan koma bila lebih dari satu)</label>
            <input type="text" id="marketplace_lainnya" name="marketplace_lainnya" value="{{ $mpLainnya }}" placeholder="Contoh: Zalora, JD.ID">
        </div>
        <p class="hint" style="margin:6px 0 0">Jika tidak ada satu pun yang dipilih, UMKM dianggap tidak berjualan di marketplace.</p>
        @error('marketplace')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="nasabah_simpanan">Nasabah simpanan</label>
        <select id="nasabah_simpanan" name="nasabah_simpanan">
            @foreach(['BRI','BANK LAIN','BELUM'] as $n)
                <option value="{{ $n }}" {{ $simpananVal === $n ? 'selected' : '' }}>{{ $n }}</option>
            @endforeach
        </select>
        @error('nasabah_simpanan')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="nasabah_pinjaman">Nasabah pinjaman</label>
        <select id="nasabah_pinjaman" name="nasabah_pinjaman">
            @foreach(['BRI','BANK LAIN','BELUM'] as $n)
                <option value="{{ $n }}" {{ $pinjamanVal === $n ? 'selected' : '' }}>{{ $n }}</option>
            @endforeach
        </select>
        @error('nasabah_pinjaman')<p class="error-text">{{ $message }}</p>@enderror
    </div>
</div>
