{{-- Modal "?" di topbar: hak akses peran yang sedang login
     (teks dari JS Space, ROLE_INFO). --}}
<div class="modal-overlay" id="roleInfoModal" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="roleInfoTitle" style="max-width: 440px;">
        <h3 id="roleInfoTitle">{{ auth()->user() && auth()->user()->role === 'admin' ? 'Hak akses Admin' : 'Hak akses Manager' }}</h3>
        <p class="msub">{{ auth()->user() && auth()->user()->role === 'admin' ? 'Ubah bobot, tambah/ubah/hapus UMKM dan kriteria, ubah nilai matriks, lihat semua tab.' : 'Hanya mengubah perbandingan AHP — bobot, CR, ranking, dan drill-down ikut terhitung ulang secara live. Data UMKM dan bobot manual terkunci.' }}</p>
        <div class="btnrow">
            <button type="button" class="btn btn-primary" id="roleInfoClose">Tutup</button>
        </div>
    </div>
</div>
