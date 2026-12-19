@extends('layouts.app')

@section('title', 'Pemantauan Pengumpulan Laporan')

@section('content')
    <div class="container pb-5">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">Pemantauan Pengumpulan Laporan Kegiatan</h1>
                <p class="text-muted mb-0">Pantau status laporan kemajuan kegiatan yang sudah Didanai.</p>
            </div>
        </div>

        <div class="card border-0 shadow-sm" aria-label="Filter pemantauan laporan">
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-12 col-md-3">
                        <label for="progress-status-filter" class="form-label small fw-semibold">Status</label>
                        <select id="progress-status-filter" class="form-select">
                            <option value="">Semua status</option>
                            <option value="sudah">Sudah</option>
                            <option value="belum">Belum</option>
                            <option value="terlambat">Terlambat</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <label for="progress-year-filter" class="form-label small fw-semibold">Tahun</label>
                        <select id="progress-year-filter" class="form-select">
                            <option value="">Semua tahun</option>
                            @for ($year = (int) date('Y'); $year >= 2020; $year--)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="progress-category-filter" class="form-label small fw-semibold">Kategori</label>
                        <select id="progress-category-filter" class="form-select">
                            <option value="">Semua kategori</option>
                            <option value="Penelitian">Penelitian</option>
                            <option value="Pengabdian">Pengabdian</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="progress-search" class="form-label small fw-semibold">Cari judul atau pengusul</label>
                        <div class="input-group">
                            <input id="progress-search" type="search" class="form-control"
                                placeholder="Cari kegiatan..." autocomplete="off">
                            <button id="progress-search-button" class="btn btn-primary" type="button"
                                aria-label="Cari">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="progress-recap-alert" class="alert alert-danger d-none mt-3" role="alert"></div>

        <div class="card border-0 shadow-sm mt-3">
            <div class="table-responsive progress-recap-table-wrap">
                <table class="table align-middle mb-0 progress-recap-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">No.</th>
                            <th scope="col">Judul Kegiatan</th>
                            <th scope="col">Pengusul</th>
                            <th scope="col">Penanggung Jawab</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Tahun</th>
                            <th scope="col">Status Pengumpulan</th>
                            <th scope="col">Batas Laporan</th>
                            <th scope="col">Luaran Jurnal</th>
                            <th scope="col">Luaran Manuskrip</th>
                            <th scope="col">Luaran Paten</th>
                        </tr>
                    </thead>
                    <tbody id="progress-recap-body" aria-live="polite">
                        <tr>
                            <td colspan="11" class="text-center text-muted py-5">Memuat data kegiatan...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <small id="progress-recap-info" class="text-muted">Memuat...</small>
                <div class="d-flex gap-2">
                    <button id="progress-recap-prev" type="button" class="btn btn-sm btn-outline-secondary" disabled>
                        Sebelumnya
                    </button>
                    <button id="progress-recap-next" type="button" class="btn btn-sm btn-outline-secondary" disabled>
                        Berikutnya
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .progress-recap-table th,
        .progress-recap-table td {
            white-space: nowrap;
        }

        .progress-recap-table td:nth-child(2) {
            white-space: normal;
            min-width: 230px;
        }

        @media (max-width: 575.98px) {
            .progress-recap-table-wrap {
                overflow-x: visible;
            }

            .progress-recap-table,
            .progress-recap-table tbody,
            .progress-recap-table tr,
            .progress-recap-table td {
                display: block;
                width: 100%;
            }

            .progress-recap-table thead {
                display: none;
            }

            .progress-recap-table tbody tr {
                border: 1px solid #dee2e6;
                border-radius: 0.5rem;
                margin: 0.75rem;
                padding: 0.25rem 0;
                width: calc(100% - 1.5rem);
            }

            .progress-recap-table tbody td {
                border: 0;
                display: grid;
                grid-template-columns: minmax(7.5rem, 42%) 1fr;
                gap: 0.5rem;
                white-space: normal;
                text-align: right;
                padding: 0.55rem 0.75rem;
            }

            .progress-recap-table tbody td::before {
                content: attr(data-label);
                color: #6c757d;
                font-size: 0.75rem;
                font-weight: 600;
                text-align: left;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const endpoint = @json(route('api.rekap_laporan_kegiatan.index'));
            const body = document.getElementById('progress-recap-body');
            const alertBox = document.getElementById('progress-recap-alert');
            const info = document.getElementById('progress-recap-info');
            const prev = document.getElementById('progress-recap-prev');
            const next = document.getElementById('progress-recap-next');
            const statusFilter = document.getElementById('progress-status-filter');
            const yearFilter = document.getElementById('progress-year-filter');
            const categoryFilter = document.getElementById('progress-category-filter');
            const search = document.getElementById('progress-search');

            let currentPage = 1;
            let lastPage = 1;

            const escapeHtml = function (value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            };

            const formatDate = function (value) {
                if (!value) return '-';
                const date = new Date(value + 'T00:00:00');
                return Number.isNaN(date.getTime())
                    ? escapeHtml(value)
                    : new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(date);
            };

            async function loadRows() {
                const params = new URLSearchParams({ page: currentPage, per_page: 20 });
                if (statusFilter.value) params.set('status', statusFilter.value);
                if (yearFilter.value) params.set('tahun', yearFilter.value);
                if (categoryFilter.value) params.set('kategori', categoryFilter.value);
                if (search.value.trim()) params.set('search', search.value.trim());

                body.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-5">Memuat data kegiatan...</td></tr>';
                alertBox.classList.add('d-none');

                try {
                    const response = await fetch(endpoint + '?' + params.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!response.ok) throw new Error(response.status === 403 ? 'Anda tidak memiliki akses.' : 'Gagal memuat data pemantauan.');
                    const payload = await response.json();
                    const rows = payload.data || [];
                    lastPage = payload.last_page || 1;

                    if (rows.length === 0) {
                        body.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-5">Tidak ada kegiatan yang sesuai filter.</td></tr>';
                    } else {
                        const outputCell = function (output) {
                            const count = Number(output?.jumlah || 0);
                            const collected = count > 0;
                            const label = collected ? 'Terkumpul (' + count + ')' : 'Belum';
                            const badge = collected ? 'success' : 'secondary';
                            return '<span class="badge bg-' + badge + '">' + label + '</span>';
                        };

                        body.innerHTML = rows.map(function (row, index) {
                            const code = row.status_laporan?.kode || 'belum';
                            const badgeClass = code === 'sudah' ? 'success' : (code === 'terlambat' ? 'danger' : 'warning');
                            const label = row.status_laporan?.label || 'Belum';
                            const deadline = formatDate(row.batas_laporan);
                            return '<tr>'
                                + '<td data-label="No.">' + ((payload.from || 1) + index) + '</td>'
                                + '<td data-label="Judul"><span class="fw-semibold">' + escapeHtml(row.judul || '-') + '</span></td>'
                                + '<td data-label="Pengusul">' + escapeHtml(row.pengusul || '-') + '</td>'
                                + '<td data-label="Penanggung Jawab">' + escapeHtml(row.penanggung_jawab || '-') + '</td>'
                                + '<td data-label="Kategori">' + escapeHtml(row.kategori || '-') + '</td>'
                                + '<td data-label="Tahun">' + escapeHtml(row.tahun_pelaksanaan || '-') + '</td>'
                                + '<td data-label="Status"><span class="badge bg-' + badgeClass + '"' + (code === 'terlambat' ? ' data-status="terlambat"' : '') + '>' + escapeHtml(label) + '</span>'
                                + (code === 'terlambat' ? ' <i class="bi bi-clock-history text-danger ms-1" title="Laporan terlambat" aria-label="Laporan terlambat"></i>' : '')
                                + '</td>'
                                + '<td data-label="Batas Laporan">' + deadline + '</td>'
                                + '<td data-label="Luaran Jurnal">' + outputCell(row.status_luaran?.jurnal) + '</td>'
                                + '<td data-label="Luaran Manuskrip">' + outputCell(row.status_luaran?.manuskrip) + '</td>'
                                + '<td data-label="Luaran Paten">' + outputCell(row.status_luaran?.paten) + '</td>'
                                + '</tr>';
                        }).join('');
                    }

                    const from = payload.total === 0 ? 0 : (payload.from || 1);
                    const to = payload.total === 0 ? 0 : (payload.to || rows.length);
                    info.textContent = 'Menampilkan ' + from + '-' + to + ' dari ' + (payload.total || 0) + ' kegiatan';
                    prev.disabled = !payload.prev_page_url;
                    next.disabled = !payload.next_page_url;
                } catch (error) {
                    body.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-5">Data tidak dapat dimuat.</td></tr>';
                    alertBox.textContent = error.message;
                    alertBox.classList.remove('d-none');
                }
            }

            [statusFilter, yearFilter, categoryFilter].forEach(function (filter) {
                filter.addEventListener('change', function () {
                    currentPage = 1;
                    loadRows();
                });
            });
            document.getElementById('progress-search-button').addEventListener('click', function () {
                currentPage = 1;
                loadRows();
            });
            search.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    currentPage = 1;
                    loadRows();
                }
            });
            prev.addEventListener('click', function () {
                if (currentPage > 1) {
                    currentPage--;
                    loadRows();
                }
            });
            next.addEventListener('click', function () {
                if (currentPage < lastPage) {
                    currentPage++;
                    loadRows();
                }
            });

            loadRows();
        });
    </script>
@endpush
