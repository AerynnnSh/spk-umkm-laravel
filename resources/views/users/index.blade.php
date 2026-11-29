@extends('layouts.app')
@section('title', 'Kelola User')
@section('content')
<section class="card" id="kelolaUserCard">
    <h2>Kelola User</h2>
    <p class="sub">Akun Admin dan Manager dibuat di sini. Tidak ada registrasi publik.</p>
    <div class="btnrow"><a class="btn primary" href="{{ route('users.create') }}">Tambah User</a></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach($users as $user)
                    <tr>
                        <td><strong>{{ $user->name }}</strong></td>
                        <td>{{ $user->email }}</td>
                        <td><span class="badge {{ $user->role === 'admin' ? 'badge-admin' : 'badge-manager' }}">{{ $user->role === 'admin' ? 'Admin' : 'Manager' }}</span></td>
                        <td>{{ $user->created_at ? $user->created_at->format('d/m/Y') : '-' }}</td>
                        <td class="actions">
                            @if(auth()->id() === $user->id)
                                <span class="text-muted small">Ini akun Anda, tidak bisa dihapus.</span>
                            @else
                                <form action="{{ route('users.destroy', $user) }}" method="POST" class="inline-form">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" data-confirm="Hapus user {{ $user->name }} ({{ $user->email }})? Tindakan ini tidak bisa dibatalkan." data-confirm-title="Hapus user" data-confirm-label="Ya, hapus">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
  var card = document.getElementById('kelolaUserCard');
  if (!card) return;
  /* Buka halaman langsung di kartu (seperti tab Ranking yang di-scroll
     ke #rankingCard): animasi halus, bukan lompat. */
  requestAnimationFrame(function () {
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
})();
</script>
@endpush
