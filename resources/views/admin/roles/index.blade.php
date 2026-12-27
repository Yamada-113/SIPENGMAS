@extends('layouts.app')

@section('title', 'Kelola Role')

@section('content')
    <div class="container pb-5">
        <div class="mb-4">
            <h1 class="h3 fw-bold text-primary mb-1">Kelola Role</h1>
            <p class="text-muted mb-0">Tambahkan role baru dan tetapkan hak aksesnya.</p>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h5 fw-bold mb-0">Tambah Role</h2>
            </div>
            <div class="card-body">
                <div id="role-form-alert" class="alert d-none" role="alert" aria-live="polite"></div>
                <form id="role-form" class="row g-3">
                    <div class="col-12 col-md-5">
                        <label for="role-name" class="form-label">Nama role</label>
                        <input id="role-name" name="nama" type="text" class="form-control" maxlength="255" required>
                    </div>
                    <div class="col-12 col-md-7">
                        <label for="role-description" class="form-label">Deskripsi (opsional)</label>
                        <input id="role-description" name="deskripsi" type="text" class="form-control" maxlength="1000">
                    </div>
                    <fieldset class="col-12">
                        <legend class="fs-6 fw-semibold">Hak akses</legend>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach ([
                                'kelola_pengguna' => 'Kelola pengguna',
                                'kelola_call' => 'Kelola call dan tenggat',
                                'kelola_role' => 'Kelola role',
                                'verifikasi_proposal' => 'Verifikasi proposal',
                                'lihat_rekap' => 'Lihat rekap',
                            ] as $permission => $label)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="hak_akses[]" value="{{ $permission }}" id="permission-{{ $permission }}">
                                    <label class="form-check-label" for="permission-{{ $permission }}">{{ $label }}</label>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="col-12">
                        <button id="role-submit" type="submit" class="btn btn-success fw-semibold">Simpan Role</button>
                    </div>
                </form>
            </div>
        </div>

        <section class="card shadow-sm border-0" aria-labelledby="role-list-heading">
            <div class="card-header bg-white py-3">
                <h2 id="role-list-heading" class="h5 fw-bold mb-0">Daftar Role</h2>
            </div>
            <div id="role-list-alert" class="alert d-none m-3 mb-0" role="alert"></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Hak Akses</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody id="role-list">
                        <tr><td colspan="3" class="text-center text-muted py-4">Memuat daftar role...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const endpoint = @json(route('api.roles.index'));
            const form = document.getElementById('role-form');
            const list = document.getElementById('role-list');
            const submit = document.getElementById('role-submit');
            const formAlert = document.getElementById('role-form-alert');
            const listAlert = document.getElementById('role-list-alert');
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

            const showAlert = (element, message, type) => {
                element.textContent = message;
                element.className = `alert alert-${type}`;
                element.classList.remove('d-none');
            };

            const loadRoles = async () => {
                list.replaceChildren();
                const loadingRow = list.insertRow();
                const loadingCell = loadingRow.insertCell();
                loadingCell.colSpan = 3;
                loadingCell.className = 'text-center text-muted py-4';
                loadingCell.textContent = 'Memuat daftar role...';

                try {
                    const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || `Gagal memuat role (HTTP ${response.status}).`);
                    if (!Array.isArray(payload.data)) throw new Error('Format daftar role tidak sesuai.');
                    list.replaceChildren();

                    if (payload.data.length === 0) {
                        const row = list.insertRow();
                        const cell = row.insertCell();
                        cell.colSpan = 3;
                        cell.className = 'text-center text-muted py-4';
                        cell.textContent = 'Belum ada role tambahan.';
                        return;
                    }

                    payload.data.forEach((role) => {
                        const row = list.insertRow();
                        row.insertCell().textContent = role.nama || role.name || '-';
                        const permissions = role.hak_akses || role.permissions || [];
                        row.insertCell().textContent = Array.isArray(permissions) && permissions.length
                            ? permissions.join(', ')
                            : 'Tidak ada hak akses';
                        row.insertCell().textContent = role.is_active ? 'Aktif' : 'Nonaktif';
                    });
                } catch (error) {
                    console.error(error);
                    list.replaceChildren();
                    showAlert(listAlert, error.message || 'Daftar role gagal dimuat.', 'danger');
                }
            };

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                formAlert.classList.add('d-none');
                const payload = {
                    nama: document.getElementById('role-name').value.trim(),
                    deskripsi: document.getElementById('role-description').value.trim(),
                    hak_akses: Array.from(form.querySelectorAll('input[name="hak_akses[]"]:checked'))
                        .map((checkbox) => checkbox.value),
                };
                submit.disabled = true;

                try {
                    const response = await fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(payload),
                    });
                    const result = await response.json();
                    if (!response.ok) {
                        const validationMessage = Object.values(result.errors || {}).flat().join(' ');
                        throw new Error(validationMessage || result.message || `Role gagal disimpan (HTTP ${response.status}).`);
                    }
                    form.reset();
                    showAlert(formAlert, result.message || 'Role berhasil ditambahkan.', 'success');
                    await loadRoles();
                } catch (error) {
                    console.error(error);
                    showAlert(formAlert, error.message || 'Role gagal disimpan.', 'danger');
                } finally {
                    submit.disabled = false;
                }
            });

            loadRoles();
        });
    </script>
@endpush
