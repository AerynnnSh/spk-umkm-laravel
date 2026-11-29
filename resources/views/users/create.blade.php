@extends('layouts.app')
@section('title', 'Tambah User')
@section('content')
<section class="card" id="tambahUserCard">
    <h2>Tambah User</h2>
    <p class="sub">Buat akun Admin atau Manager baru. Kata sandi minimal 8 karakter.</p>
    <form action="{{ route('users.store') }}" method="POST">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="name">Nama</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required class="{{ $errors->has('name') ? 'input-error' : '' }}">
                @error('name')<p class="error-text">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required class="{{ $errors->has('email') ? 'input-error' : '' }}">
                @error('email')<p class="error-text">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="password">Kata sandi</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $errors->has('password') ? 'input-error' : '' }}">
                    <button type="button" class="peek-btn" data-peek="password" aria-label="Lihat kata sandi">Lihat</button>
                </div>
                <span class="hint">Minimal 8 karakter.</span>
                @error('password')<p class="error-text">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="role">Role</label>
                <select id="role" name="role" required>
                    <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="manager" {{ old('role') === 'manager' ? 'selected' : '' }}>Manager</option>
                </select>
                @error('role')<p class="error-text">{{ $message }}</p>@enderror
            </div>
        </div>
        <div style="display:flex;gap:10px">
            <button type="submit" class="btn btn-primary" data-confirm="Buat user baru ini?" data-confirm-title="Buat user" data-confirm-label="Ya, buat">Simpan</button>
            <a class="btn btn-ghost" href="{{ route('users.index') }}">Batal</a>
        </div>
    </form>
</section>
@endsection

@push('scripts')
<script>
(function () {
  var card = document.getElementById('tambahUserCard');
  if (!card) return;
  /* Buka halaman langsung di kartu (seperti tab Ranking yang di-scroll
     ke #rankingCard): animasi halus, bukan lompat. */
  requestAnimationFrame(function () {
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
})();
</script>
@endpush
