@extends('layouts.app')

@section('title', 'Pengumuman Pengusul Seleksi')

@section('content')
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <span class="badge rounded-pill text-bg-primary mb-2">Pengumuman Seleksi</span>
                <h1 class="h3 fw-bold mb-2">Pengumuman Daftar Pengusul Seleksi</h1>
                <p class="text-muted mb-0">
                    Daftar pengusul yang proposalnya berada pada tahap seleksi dan telah lolos pemeriksaan yang diwajibkan.
                </p>
            </div>
            <div class="small text-muted">
                Data diperbarui sesuai status seleksi yang tersimpan di sistem.
            </div>
        </div>

        <section class="card shadow-sm border-0" aria-labelledby="selection-applicants-heading">
            <div class="card-header bg-white border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 py-3">
                <div>
                    <h2 class="h5 fw-bold mb-1" id="selection-applicants-heading">Daftar Pengusul Seleksi</h2>
                    <p class="small text-muted mb-0">Proposal Draf, Ditolak, dan yang tidak lulus administrasi tidak ditampilkan.</p>
                </div>
                <span class="badge rounded-pill text-bg-light border text-primary px-3 py-2">Tahap Seleksi</span>
            </div>

            <div id="selection-applicants-alert" class="alert alert-danger d-none m-3 mb-0"
                role="alert" aria-live="assertive"></div>

            <div class="table-responsive selection-applicants-table-wrap">
                <table class="table table-hover align-middle mb-0 selection-applicants-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center">No.</th>
                            <th scope="col">Ketua Pengusul</th>
                            <th scope="col">Judul Proposal</th>
                            <th scope="col">Skema</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody id="selection-applicants-list" aria-live="polite">
                        <tr class="selection-applicant-state">
                            <td colspan="6" class="text-center text-muted py-5">Memuat daftar pengusul seleksi...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-light d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <small class="text-muted" id="selection-applicants-pagination-info" aria-live="polite">Memuat daftar...</small>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="selection-applicants-prev" disabled>
                        Sebelumnya
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="selection-applicants-next" disabled>
                        Berikutnya
                    </button>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('styles')
    <style>
        .selection-applicants-table {
            table-layout: fixed;
            width: 100%;
        }

        .selection-applicants-table th,
        .selection-applicants-table td {
            overflow-wrap: anywhere;
            border-bottom: 1px solid var(--bs-border-color);
        }

        .selection-applicants-table th:first-child,
        .selection-applicants-table td:first-child {
            width: 4.5rem;
        }

        @media (max-width: 575.98px) {
            .selection-applicants-table-wrap {
                overflow-x: visible;
            }

            .selection-applicants-table thead {
                display: none;
            }

            .selection-applicants-table,
            .selection-applicants-table tbody,
            .selection-applicants-table tbody tr,
            .selection-applicants-table tbody td {
                display: block;
                width: 100%;
            }

            .selection-applicants-table tbody tr:not(.selection-applicant-state) {
                padding: 0.75rem 1rem;
                border-bottom: 1px solid var(--bs-border-color);
            }

            .selection-applicants-table tbody td {
                display: grid;
                grid-template-columns: 7.25rem minmax(0, 1fr);
                gap: 0.5rem;
                padding: 0.35rem 0.25rem;
                border: 0;
            }

            .selection-applicants-table tbody td:first-child {
                display: none;
            }

            .selection-applicants-table tbody td::before {
                content: attr(data-label);
                color: var(--bs-secondary-color);
                font-weight: 600;
            }

            .selection-applicants-table tbody tr.selection-applicant-state td {
                display: block;
                text-align: center;
            }

            .selection-applicants-table tbody tr.selection-applicant-state td::before {
                content: none;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const endpoint = @json(route('api.pengusul_seleksi.index'));
            const list = document.getElementById('selection-applicants-list');
            const alertBox = document.getElementById('selection-applicants-alert');
            const paginationInfo = document.getElementById('selection-applicants-pagination-info');
            const previousButton = document.getElementById('selection-applicants-prev');
            const nextButton = document.getElementById('selection-applicants-next');
            const perPage = 10;
            let currentPage = 1;
            let lastPage = 1;
            let isLoading = false;

            const showState = (message) => {
                const row = document.createElement('tr');
                row.className = 'selection-applicant-state';
                const cell = document.createElement('td');
                cell.colSpan = 6;
                cell.className = 'text-center text-muted py-5';
                cell.textContent = message;
                row.appendChild(cell);
                list.replaceChildren(row);
            };

            const updatePagination = () => {
                previousButton.disabled = isLoading || currentPage <= 1;
                nextButton.disabled = isLoading || currentPage >= lastPage;
            };

            const createCell = (label, value, className = '') => {
                const cell = document.createElement('td');
                cell.dataset.label = label;
                cell.className = className;
                cell.textContent = value || '-';
                return cell;
            };

            const renderApplicants = (applicants) => {
                if (applicants.length === 0) {
                    showState('Belum ada pengusul pada tahap seleksi untuk ditampilkan.');
                    return;
                }

                const rows = applicants.map((applicant, index) => {
                    const row = document.createElement('tr');
                    const numberCell = createCell('No.', String(((currentPage - 1) * perPage) + index + 1), 'text-center text-muted');
                    numberCell.dataset.label = '';
                    row.append(
                        numberCell,
                        createCell('Ketua Pengusul', applicant.nama_ketua),
                        createCell('Judul Proposal', applicant.judul, 'fw-semibold'),
                        createCell('Skema', applicant.skema),
                        createCell('Kategori', applicant.kategori),
                        createCell('Status', applicant.status)
                    );
                    return row;
                });

                list.replaceChildren(...rows);
            };

            const loadApplicants = async (page = 1) => {
                if (isLoading) return;

                isLoading = true;
                alertBox.classList.add('d-none');
                alertBox.textContent = '';
                showState('Memuat daftar pengusul seleksi...');
                paginationInfo.textContent = 'Memuat daftar...';
                updatePagination();

                try {
                    const url = new URL(endpoint, window.location.origin);
                    url.searchParams.set('per_page', String(perPage));
                    url.searchParams.set('page', String(page));

                    const response = await fetch(url, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    });

                    if (response.redirected) {
                        throw new Error('Sesi Anda telah berakhir. Silakan masuk kembali.');
                    }

                    let payload;
                    try {
                        payload = await response.json();
                    } catch {
                        throw new Error('Data pengusul seleksi tidak dapat dibaca. Muat ulang halaman dan coba lagi.');
                    }

                    if (!response.ok) {
                        throw new Error(payload.message || `Daftar pengusul seleksi gagal dimuat (HTTP ${response.status}).`);
                    }

                    if (!Array.isArray(payload.data)) {
                        throw new Error('Format daftar pengusul seleksi dari server tidak sesuai.');
                    }

                    currentPage = payload.current_page || page;
                    lastPage = payload.last_page || 1;
                    renderApplicants(payload.data);
                    paginationInfo.textContent = payload.total
                        ? `Menampilkan ${payload.from}-${payload.to} dari ${payload.total} pengusul seleksi`
                        : 'Total 0 pengusul seleksi';
                } catch (error) {
                    showState('Daftar pengusul seleksi belum dapat ditampilkan.');
                    alertBox.textContent = error.message || 'Daftar pengusul seleksi gagal dimuat.';
                    alertBox.classList.remove('d-none');
                    paginationInfo.textContent = 'Daftar gagal dimuat.';
                } finally {
                    isLoading = false;
                    updatePagination();
                }
            };

            previousButton.addEventListener('click', () => loadApplicants(currentPage - 1));
            nextButton.addEventListener('click', () => loadApplicants(currentPage + 1));
            loadApplicants();
        });
    </script>
@endpush
