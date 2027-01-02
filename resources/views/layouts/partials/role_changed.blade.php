{{-- A-04: pemberitahuan saat role pengguna diubah di sesi aktif --}}
@auth
    @php
        $roleSekarang = auth()->user()->role;
        $roleSebelumnya = session('role_terakhir');
        session(['role_terakhir' => $roleSekarang]);
    @endphp

    @if ($roleSebelumnya !== null && $roleSebelumnya !== $roleSekarang)
        <div class="container">
            <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm" role="alert">
                <i class="bi bi-shield-check me-2"></i>
                <strong>Hak akses diperbarui.</strong>
                Role Anda sekarang <strong>{{ $roleSekarang ?? '-' }}</strong>. Jika menu belum sesuai, silakan masuk ulang.
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-warning ms-2">Masuk ulang</button>
                </form>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        </div>
    @endif
@endauth
