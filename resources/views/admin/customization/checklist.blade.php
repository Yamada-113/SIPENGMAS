@extends('layouts.app')

@section('title', 'Checklist Evaluasi')

@section('content')
    <div class="container pb-5">
        <div class="mb-4">
            <h1 class="h3 fw-bold text-primary mb-1">Checklist Evaluasi</h1>
            <p class="text-muted mb-0">Atur butir parameter yang dipakai pada evaluasi proposal.</p>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3">
                <h2 id="item-form-heading" class="h5 fw-bold mb-0">Tambah Butir</h2>
            </div>
            <div class="card-body">
                <div id="item-form-alert" class="alert d-none" role="alert" aria-live="polite"></div>
                <form id="item-form" class="row g-3" novalidate>
                    <div class="col-12 col-md-5">
                        <label for="item-name" class="form-label">Nama butir</label>
                        <input id="item-name" type="text" class="form-control" maxlength="255">
                    </div>
                    <div class="col-12 col-md-7">
                        <label for="item-description" class="form-label">Deskripsi (opsional)</label>
                        <input id="item-description" type="text" class="form-control" maxlength="5000">
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button id="item-submit" type="submit" class="btn btn-success fw-semibold">Simpan Butir</button>
                        <button id="item-cancel" type="button" class="btn btn-outline-secondary d-none">Batal</button>
                    </div>
                </form>
            </div>
        </div>

        <section class="card shadow-sm border-0" aria-labelledby="item-list-heading">
            <div class="card-header bg-white py-3">
                <h2 id="item-list-heading" class="h5 fw-bold mb-0">Daftar Butir</h2>
            </div>
            <div id="item-list-alert" class="alert d-none m-3 mb-0" role="alert"></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Urutan</th>
                            <th scope="col">Nama</th>
                            <th scope="col">Deskripsi</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="item-list"></tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const endpoint = @json(route('api.checklist_items.index'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const byId = (id) => document.getElementById(id);
            const form = byId('item-form');
            const list = byId('item-list');
            const formAlert = byId('item-form-alert');
            const listAlert = byId('item-list-alert');

            let items = [];
            let editingId = null;
            let busy = false;

            const showAlert = (element, message, type) => {
                element.textContent = message;
                element.className = `alert alert-${type}`;
            };
            const hideAlerts = () => {
                formAlert.classList.add('d-none');
                listAlert.classList.add('d-none');
            };

            const request = async (url, method = 'GET', body = null) => {
                const response = await fetch(url, {
                    method,
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: body ? JSON.stringify(body) : null,
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const validation = [...new Set(Object.values(result.errors || {}).flat())].join(' ');
                    throw new Error(validation || result.message || `Permintaan gagal (HTTP ${response.status}).`);
                }
                return result;
            };

            const messageRow = (text) => {
                list.replaceChildren();
                const cell = list.insertRow().insertCell();
                cell.colSpan = 5;
                cell.className = 'text-center text-muted py-4';
                cell.textContent = text;
            };

            const button = (label, style, onClick, disabled = false) => {
                const element = document.createElement('button');
                element.type = 'button';
                element.className = `btn btn-sm btn-${style} ms-1`;
                element.textContent = label;
                element.disabled = disabled;
                element.addEventListener('click', onClick);
                return element;
            };

            const resetForm = () => {
                editingId = null;
                form.reset();
                byId('item-form-heading').textContent = 'Tambah Butir';
                byId('item-cancel').classList.add('d-none');
            };

            const startEdit = (item) => {
                hideAlerts();
                editingId = item.id;
                byId('item-name').value = item.nama;
                byId('item-description').value = item.deskripsi || '';
                byId('item-form-heading').textContent = 'Ubah Butir';
                byId('item-cancel').classList.remove('d-none');
                byId('item-name').focus();
            };

            const render = () => {
                if (items.length === 0) {
                    messageRow('Belum ada butir checklist.');
                    return;
                }
                list.replaceChildren();
                items.forEach((item, index) => {
                    const row = list.insertRow();

                    const order = row.insertCell();
                    order.className = 'text-nowrap';
                    order.append(
                        `${index + 1}`,
                        button('↑', 'outline-secondary', () => move(index, -1), index === 0),
                        button('↓', 'outline-secondary', () => move(index, 1), index === items.length - 1),
                    );

                    row.insertCell().textContent = item.nama;
                    row.insertCell().textContent = item.deskripsi || '-';

                    const badge = document.createElement('span');
                    badge.className = `badge ${item.is_active ? 'bg-success' : 'bg-secondary'}`;
                    badge.textContent = item.is_active ? 'Aktif' : 'Nonaktif';
                    row.insertCell().append(badge);

                    const actions = row.insertCell();
                    actions.className = 'text-end text-nowrap';
                    actions.append(
                        button('Ubah', 'outline-primary', () => startEdit(item)),
                        button(item.is_active ? 'Nonaktifkan' : 'Aktifkan', 'outline-warning', () => toggle(item)),
                        button('Hapus', 'outline-danger', () => remove(item)),
                    );
                });
            };

            const load = async () => {
                try {
                    const result = await request(endpoint);
                    items = result.data;
                    render();
                } catch (error) {
                    messageRow('Daftar butir gagal dimuat.');
                    showAlert(listAlert, error.message, 'danger');
                }
            };

            // Cegah klik ganda, lalu muat ulang daftar setelah aksi selesai.
            const run = async (alertElement, action) => {
                if (busy) return;
                busy = true;
                hideAlerts();
                try {
                    const message = await action();
                    showAlert(alertElement, message, 'success');
                } catch (error) {
                    showAlert(alertElement, error.message, 'danger');
                }
                await load();
                busy = false;
            };

            const move = (index, step) => run(listAlert, async () => {
                const ordered = [...items];
                [ordered[index], ordered[index + step]] = [ordered[index + step], ordered[index]];
                for (const [position, item] of ordered.entries()) {
                    if (item.urutan !== position + 1) {
                        await request(`${endpoint}/${item.id}`, 'PUT', { urutan: position + 1 });
                    }
                }
                return 'Urutan berhasil diperbarui.';
            });

            const toggle = (item) => run(listAlert, async () => {
                await request(`${endpoint}/${item.id}`, 'PUT', { is_active: !item.is_active });
                return `Butir berhasil ${item.is_active ? 'dinonaktifkan' : 'diaktifkan'}.`;
            });

            const remove = (item) => {
                if (!confirm(`Hapus butir "${item.nama}"?`)) return;
                run(listAlert, async () => {
                    const result = await request(`${endpoint}/${item.id}`, 'DELETE');
                    if (editingId === item.id) resetForm();
                    return result.message;
                });
            };

            form.addEventListener('submit', (event) => {
                event.preventDefault();
                run(formAlert, async () => {
                    const body = {
                        nama: byId('item-name').value.trim(),
                        deskripsi: byId('item-description').value.trim(),
                    };
                    if (editingId === null) {
                        body.urutan = Math.max(0, ...items.map((item) => item.urutan)) + 1;
                    }
                    const url = editingId === null ? endpoint : `${endpoint}/${editingId}`;
                    const result = await request(url, editingId === null ? 'POST' : 'PUT', body);
                    resetForm();
                    return result.message;
                });
            });

            byId('item-cancel').addEventListener('click', () => {
                hideAlerts();
                resetForm();
            });

            messageRow('Memuat daftar butir...');
            load();
        });
    </script>
@endpush
