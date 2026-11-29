{{-- Kartu form Tambah/Ubah kriteria (inline di bawah tabel, ikut Space).
     Mode Ubah bila $editKriteria terisi (via ?edit=id). --}}
@php $edit = $editKriteria ?? null; @endphp
<div class="card" id="formKritCard">
    <h3>{{ $edit ? 'Ubah kriteria' : 'Tambah kriteria' }}</h3>
    <p class="sub">Kriteria Benefit makin besar nilainya makin baik. Kriteria Cost makin kecil makin baik, normalisasinya memakai nilai minimum dibagi nilai. Nilai kriteria baru diisi per UMKM pada tab Matriks.</p>
    <form method="POST" action="{{ $edit ? route('kriteria.update', $edit) : route('kriteria.store') }}">
        @csrf
        @if($edit) @method('PUT') @endif
        <div class="form-grid">
            <div>
                <label for="fkKode">Kode kriteria (wajib unik, contoh C6)</label>
                <input type="text" id="fkKode" name="kode" value="{{ old('kode', $edit->kode ?? '') }}" required>
                @error('kode')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="fkNama">Nama kriteria</label>
                <input type="text" id="fkNama" name="nama" value="{{ old('nama', $edit->nama ?? '') }}" required>
                @error('nama')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="fkJenis">Jenis kriteria</label>
                <select id="fkJenis" name="jenis">
                    <option value="benefit"{{ old('jenis', $edit->jenis ?? 'benefit') === 'benefit' ? ' selected' : '' }}>Benefit</option>
                    <option value="cost"{{ old('jenis', $edit->jenis ?? 'benefit') === 'cost' ? ' selected' : '' }}>Cost</option>
                </select>
                @error('jenis')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="fkSkala">Skala penilaian</label>
                <input type="text" id="fkSkala" name="skala_penilaian" placeholder="Contoh: 0-5 = skor penilaian" value="{{ old('skala_penilaian', $edit->skala_penilaian ?? '') }}">
                @error('skala_penilaian')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="fkSumber">Kolom sumber data</label>
                <input type="text" id="fkSumber" name="sumber_data" placeholder="Contoh: OMZET BULANAN" value="{{ old('sumber_data', $edit->sumber_data ?? '') }}">
                @error('sumber_data')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="fkAlasan">Alasan</label>
                <input type="text" id="fkAlasan" name="alasan" placeholder="Kenapa kriteria ini dipakai" value="{{ old('alasan', $edit->alasan ?? '') }}">
                @error('alasan')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="fkBobot">Bobot awal (0 sampai 1)</label>
                <input type="number" id="fkBobot" name="bobot" min="0" max="1" step="0.0001" value="{{ old('bobot', $edit ? number_format((float) $edit->bobot, 4, '.', '') : '0.1') }}" required>
                @error('bobot')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="btnrow">
            <button class="btn primary" type="submit">Simpan</button>
            <a class="btn" href="{{ route('kriteria.index') }}">Batal</a>
        </div>
    </form>
</div>
