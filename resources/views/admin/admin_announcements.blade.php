@extends('layouts.app')

@section('title', 'Kelola Call for Proposal')

@section('content')
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Kelola Call for Proposal</h4>
                <p class="text-muted mb-0">Atur kategori, periode pendaftaran, tenggat pengajuan proposal, dan panduan PDF untuk setiap call.</p>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold" id="announcement-form-title">Buat Pengumuman</h5>
            </div>
            <div class="card-body">
                <div id="announcement-form-alert" class="alert d-none" role="alert" aria-live="polite"></div>

                <form id="announcement-form">
                    <div class="mb-3">
                        <label for="announcement-title" class="form-label fw-semibold">Judul</label>
                        <input type="text" class="form-control" id="announcement-title" name="title"
                            maxlength="255" required>
                    </div>

                    <div class="mb-3">
                        <label for="announcement-content" class="form-label fw-semibold">Isi Pengumuman</label>
                        <textarea class="form-control" id="announcement-content" name="content" rows="5" required></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="announcement-category" class="form-label fw-semibold">Kategori Call</label>
                        <select class="form-select" id="announcement-category" name="kategori" required>
                            <option value="Pengabdian">Pengabdian</option>
                            <option value="Penelitian">Penelitian</option>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="announcement-open-date" class="form-label fw-semibold">Tanggal Buka Pendaftaran</label>
                            <input type="date" class="form-control" id="announcement-open-date" name="tanggal_buka" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="announcement-close-date" class="form-label fw-semibold">Tanggal Tutup Pendaftaran</label>
                            <input type="date" class="form-control" id="announcement-close-date" name="tanggal_tutup" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="announcement-proposal-deadline" class="form-label fw-semibold">Tenggat Pengajuan Proposal</label>
                        <input type="date" class="form-control" id="announcement-proposal-deadline" name="tenggat_pengajuan" disabled>
                        <div class="form-text">Tidak boleh sebelum hari ini atau sebelum tanggal pembukaan call. Aktif bila tanggal buka dan tanggal tutup pendaftaran sudah diisi.</div>
                    </div>

                    <div class="mb-3">
                        <label for="announcement-attachment" class="form-label fw-semibold">Lampiran Panduan (PDF)</label>
                        <input type="file" class="form-control" id="announcement-attachment" name="attachment"
                            accept=".pdf,application/pdf" required>
                        <div class="form-text" id="announcement-attachment-help">
                            Format PDF, ukuran maksimal 5 MB.
                        </div>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="announcement-published" checked>
                        <label class="form-check-label" for="announcement-published">
                            Publikasikan agar dapat dilihat dan diunduh oleh pengusul
                        </label>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success fw-semibold" id="announcement-submit">
                            Terbitkan Pengumuman
                        </button>
                        <button type="button" class="btn btn-outline-secondary d-none" id="announcement-cancel-edit">
                            Batal Edit
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold">Daftar Pengumuman</h5>
            </div>
            <div id="announcement-list-alert" class="alert d-none m-3 mb-0" role="alert" aria-live="polite"></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="px-3">Judul</th>
                            <th>Kategori</th>
                            <th>Periode</th>
                            <th>Tenggat Pengajuan</th>
                            <th>Isi</th>
                            <th>Status</th>
                            <th>Lampiran</th>
                            <th class="text-end px-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="announcement-list">
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Memuat pengumuman...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-light d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <small class="text-muted" id="announcement-pagination-info">Memuat daftar...</small>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="announcement-prev" disabled>
                        Sebelumnya
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="announcement-next" disabled>
                        Berikutnya
                    </button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const api = {
                index: @json(route('api.announcements.index')),
                store: @json(route('api.announcements.store')),
                update: @json(route('api.announcements.update', ['announcement' => '__ID__'])),
                destroy: @json(route('api.announcements.destroy', ['announcement' => '__ID__'])),
            };
            const form = document.getElementById('announcement-form');
            const titleInput = document.getElementById('announcement-title');
            const contentInput = document.getElementById('announcement-content');
            const categoryInput = document.getElementById('announcement-category');
            const openDateInput = document.getElementById('announcement-open-date');
            const closeDateInput = document.getElementById('announcement-close-date');
            const attachmentInput = document.getElementById('announcement-attachment');
            const publishedInput = document.getElementById('announcement-published');
            const submitButton = document.getElementById('announcement-submit');
            const cancelEditButton = document.getElementById('announcement-cancel-edit');
            const formTitle = document.getElementById('announcement-form-title');
            const formAlert = document.getElementById('announcement-form-alert');
            const listAlert = document.getElementById('announcement-list-alert');
            const listBody = document.getElementById('announcement-list');
            const paginationInfo = document.getElementById('announcement-pagination-info');
            const previousButton = document.getElementById('announcement-prev');
            const nextButton = document.getElementById('announcement-next');
            const proposalDeadlineInput = document.getElementById('announcement-proposal-deadline');
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const announcementsById = new Map();
            const pageSize = 20;
            let currentPage = 1;
            let lastPage = 1;

            const showAlert = (element, message, type) => {
                element.textContent = message;
                element.className = `alert alert-${type}`;
                element.classList.remove('d-none');
            };

            const clearAlert = (element) => {
                element.classList.add('d-none');
                element.textContent = '';
            };

            const updateProposalDeadlineAvailability = () => {
                proposalDeadlineInput.disabled = !(openDateInput.value && closeDateInput.value);
                const today = new Date();
                const minimumDate = [
                    today.getFullYear(),
                    String(today.getMonth() + 1).padStart(2, '0'),
                    String(today.getDate()).padStart(2, '0'),
                ].join('-');
                proposalDeadlineInput.min = openDateInput.value > minimumDate
                    ? openDateInput.value
                    : minimumDate;
                proposalDeadlineInput.setCustomValidity(
                    proposalDeadlineInput.value && proposalDeadlineInput.value < proposalDeadlineInput.min
                        ? 'Tanggal tenggat tidak boleh sebelum hari ini atau tanggal buka call.'
                        : ''
                );
            };

            const appendCell = (row, text, className = '') => {
                const cell = row.insertCell();
                cell.textContent = text;
                if (className) cell.className = className;
                return cell;
            };

            const createActionButton = (label, className, onClick) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = `btn btn-sm ${className}`;
                button.textContent = label;
                button.addEventListener('click', onClick);
                return button;
            };

            const resetForm = () => {
                form.reset();
                delete form.dataset.announcementId;
                attachmentInput.required = true;
                formTitle.textContent = 'Buat Pengumuman';
                submitButton.textContent = 'Terbitkan Pengumuman';
                cancelEditButton.classList.add('d-none');
                document.getElementById('announcement-attachment-help').textContent =
                    'Format PDF, ukuran maksimal 5 MB.';
                clearAlert(formAlert);
                updateProposalDeadlineAvailability();
            };

            const editAnnouncement = (announcement) => {
                form.dataset.announcementId = announcement.id;
                titleInput.value = announcement.title;
                contentInput.value = announcement.content;
                categoryInput.value = announcement.kategori;
                openDateInput.value = announcement.tanggal_buka || '';
                closeDateInput.value = announcement.tanggal_tutup || '';
                proposalDeadlineInput.value = announcement.tenggat_pengajuan || '';
                publishedInput.checked = announcement.is_published;
                attachmentInput.value = '';
                attachmentInput.required = false;
                formTitle.textContent = 'Edit Pengumuman';
                submitButton.textContent = 'Simpan Perubahan';
                cancelEditButton.classList.remove('d-none');
                document.getElementById('announcement-attachment-help').textContent =
                    'Lampiran PDF saat ini tetap digunakan jika tidak memilih file pengganti.';
                clearAlert(formAlert);
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                updateProposalDeadlineAvailability();
            };

            const deleteAnnouncement = async (announcement) => {
                if (!window.confirm(`Hapus pengumuman "${announcement.title}" beserta lampirannya?`)) return;

                try {
                    const response = await fetch(api.destroy.replace('__ID__', encodeURIComponent(announcement.id)), {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        throw new Error(`Gagal menghapus pengumuman (HTTP ${response.status}).`);
                    }

                    showAlert(listAlert, 'Pengumuman berhasil dihapus.', 'success');
                    await loadAnnouncements(currentPage);
                } catch (error) {
                    console.error(error);
                    showAlert(listAlert, error.message || 'Pengumuman gagal dihapus.', 'danger');
                }
            };

            const renderAnnouncements = (announcements) => {
                listBody.replaceChildren();
                announcementsById.clear();

                if (announcements.length === 0) {
                    const row = listBody.insertRow();
                    const cell = row.insertCell();
                    cell.colSpan = 8;
                    cell.className = 'text-center text-muted py-4';
                    cell.textContent = 'Belum ada pengumuman.';
                    return;
                }

                announcements.forEach((announcement) => {
                    announcementsById.set(String(announcement.id), announcement);
                    const row = listBody.insertRow();
                    const titleCell = appendCell(row, announcement.title, 'px-3 fw-semibold');
                    titleCell.style.minWidth = '180px';
                    appendCell(row, announcement.kategori);
                    appendCell(row, announcement.tanggal_buka && announcement.tanggal_tutup
                        ? `${announcement.tanggal_buka} – ${announcement.tanggal_tutup}`
                        : 'Belum diatur');
                    appendCell(row, announcement.tenggat_pengajuan || 'Belum diatur');
                    const contentCell = appendCell(row, announcement.content);
                    contentCell.style.minWidth = '240px';
                    contentCell.style.whiteSpace = 'pre-line';

                    const statusCell = row.insertCell();
                    const status = document.createElement('span');
                    status.className = `badge ${announcement.is_published ? 'text-bg-success' : 'text-bg-secondary'}`;
                    status.textContent = announcement.is_published ? 'Terbit' : 'Draft';
                    statusCell.appendChild(status);

                    const attachmentCell = row.insertCell();
                    const downloadLink = document.createElement('a');
                    downloadLink.href = announcement.attachment_url;
                    downloadLink.className = 'btn btn-sm btn-outline-danger';
                    downloadLink.textContent = 'Unduh PDF';
                    attachmentCell.appendChild(downloadLink);

                    const actionCell = row.insertCell();
                    actionCell.className = 'text-end px-3 text-nowrap';
                    actionCell.append(
                        createActionButton('Edit', 'btn-outline-primary me-1', () => editAnnouncement(announcement)),
                        createActionButton('Hapus', 'btn-outline-danger', () => deleteAnnouncement(announcement))
                    );
                });
            };

            async function loadAnnouncements(page = 1) {
                clearAlert(listAlert);

                try {
                    const url = new URL(api.index, window.location.origin);
                    url.searchParams.set('page', page);
                    url.searchParams.set('per_page', pageSize);
                    listBody.innerHTML =
                        '<tr><td colspan="8" class="text-center text-muted py-4">Memuat pengumuman...</td></tr>';
                    const response = await fetch(url, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        throw new Error(`Gagal memuat pengumuman (HTTP ${response.status}).`);
                    }

                    const payload = await response.json();
                    currentPage = payload.current_page || 1;
                    lastPage = payload.last_page || 1;
                    renderAnnouncements(Array.isArray(payload.data) ? payload.data : []);
                    paginationInfo.textContent =
                        `Halaman ${currentPage} dari ${lastPage} · Total ${payload.total || 0} pengumuman`;
                    previousButton.disabled = currentPage <= 1;
                    nextButton.disabled = currentPage >= lastPage;
                } catch (error) {
                    console.error(error);
                    listBody.innerHTML =
                        '<tr><td colspan="8" class="text-center text-muted py-4">Daftar pengumuman tidak dapat dimuat.</td></tr>';
                    paginationInfo.textContent = 'Daftar tidak tersedia.';
                    previousButton.disabled = true;
                    nextButton.disabled = true;
                    showAlert(listAlert, error.message || 'Daftar pengumuman tidak dapat dimuat.', 'danger');
                }
            }

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                clearAlert(formAlert);

                const file = attachmentInput.files[0];
                if (!form.dataset.announcementId && !file) {
                    showAlert(formAlert, 'Lampiran panduan PDF wajib diunggah.', 'danger');
                    return;
                }
                if (file && file.size > 5 * 1024 * 1024) {
                    showAlert(formAlert, 'Ukuran lampiran maksimal 5 MB.', 'danger');
                    return;
                }

                const formData = new FormData();
                formData.append('title', titleInput.value);
                formData.append('content', contentInput.value);
                formData.append('kategori', categoryInput.value);
                formData.append('tanggal_buka', openDateInput.value);
                formData.append('tanggal_tutup', closeDateInput.value);
                formData.append('tenggat_pengajuan', proposalDeadlineInput.value);
                formData.append('is_published', publishedInput.checked ? '1' : '0');
                if (file) formData.append('attachment', file);

                const announcementId = form.dataset.announcementId;
                const url = announcementId
                    ? api.update.replace('__ID__', encodeURIComponent(announcementId))
                    : api.store;
                if (announcementId) formData.append('_method', 'PATCH');

                submitButton.disabled = true;

                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: formData,
                        credentials: 'same-origin',
                    });
                    const payload = await response.json();

                    if (!response.ok) {
                        const validationMessage = Object.values(payload.errors || {}).flat().join(' ');
                        throw new Error(validationMessage || payload.message || `Permintaan gagal (HTTP ${response.status}).`);
                    }

                    resetForm();
                    showAlert(formAlert, announcementId
                        ? 'Pengumuman berhasil diperbarui.'
                        : 'Pengumuman berhasil disimpan.', 'success');
                    await loadAnnouncements(1);
                } catch (error) {
                    console.error(error);
                    showAlert(formAlert, error.message || 'Pengumuman gagal disimpan.', 'danger');
                } finally {
                    submitButton.disabled = false;
                }
            });

            cancelEditButton.addEventListener('click', resetForm);
            openDateInput.addEventListener('input', updateProposalDeadlineAvailability);
            closeDateInput.addEventListener('input', updateProposalDeadlineAvailability);
            proposalDeadlineInput.addEventListener('input', updateProposalDeadlineAvailability);
            previousButton.addEventListener('click', () => loadAnnouncements(currentPage - 1));
            nextButton.addEventListener('click', () => loadAnnouncements(currentPage + 1));
            updateProposalDeadlineAvailability();
            loadAnnouncements();
        });
    </script>
@endpush
