@extends('layouts.app')

@section('title', 'Pengumuman Penerima Hibah')

@section('content')
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <span class="badge rounded-pill text-bg-success mb-2">Pengumuman Resmi</span>
                <h1 class="h3 fw-bold mb-2">Pengumuman Penerima Hibah</h1>
                <p class="text-muted mb-0">
                    Daftar proposal yang telah ditetapkan berstatus Didanai.
                </p>
            </div>
            <div class="small text-muted">
                Data diperbarui sesuai keputusan seleksi yang tersimpan di sistem.
            </div>
        </div>

        <section class="card shadow-sm border-0" aria-labelledby="funded-proposals-heading">
            <div class="card-header bg-white border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 py-3">
                <div>
                    <h2 class="h5 fw-bold mb-1" id="funded-proposals-heading">Daftar Penerima Hibah</h2>
                    <p class="small text-muted mb-0">Proposal yang belum didanai atau masih dalam proses tidak ditampilkan.</p>
                </div>
                <span class="badge rounded-pill text-bg-light border text-success px-3 py-2">Status: Didanai</span>
            </div>

            <div id="funded-proposals-alert" class="alert alert-danger d-none m-3 mb-0" role="alert"
                aria-live="assertive"></div>

            <div class="table-responsive funded-proposals-table-wrap">
                <table class="table table-hover align-middle mb-0 funded-proposals-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center">No.</th>
                            <th scope="col">Ketua Pengusul</th>
                            <th scope="col">Judul Proposal</th>
                            <th scope="col">Skema</th>
                            <th scope="col">Kategori</th>
                        </tr>
                    </thead>
                    <tbody id="funded-proposals-list" aria-live="polite">
                        <tr class="funded-proposals-state">
                            <td colspan="5" class="text-center text-muted py-5">Memuat daftar penerima hibah...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-light d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <small class="text-muted" id="funded-proposals-pagination-info" aria-live="polite">Memuat daftar...</small>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="funded-proposals-prev" disabled>
                        Sebelumnya
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="funded-proposals-next" disabled>
                        Berikutnya
                    </button>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('styles')
    <style>
        .funded-proposals-table {
            table-layout: fixed;
            width: 100%;
        }

        .funded-proposals-table th:first-child,
        .funded-proposals-table td:first-child {
            width: 4.5rem;
        }

        .funded-proposals-table th,
        .funded-proposals-table td {
            overflow-wrap: anywhere;
        }

        @media (max-width: 575.98px) {
            .funded-proposals-table-wrap {
                overflow-x: visible;
            }

            .funded-proposals-table thead {
                display: none;
            }

            .funded-proposals-table,
            .funded-proposals-table tbody,
            .funded-proposals-table tbody tr,
            .funded-proposals-table tbody td {
                display: block;
                width: 100%;
            }

            .funded-proposals-table tbody tr:not(.funded-proposals-state) {
                padding: 0.75rem 1rem;
                border-bottom: 1px solid var(--bs-border-color);
            }

            .funded-proposals-table tbody tr:not(.funded-proposals-state):last-child {
                border-bottom: 0;
            }

            .funded-proposals-table tbody td {
                display: grid;
                grid-template-columns: 7.25rem minmax(0, 1fr);
                gap: 0.5rem;
                padding: 0.35rem 0.25rem;
                border: 0;
            }

            .funded-proposals-table tbody td:first-child {
                display: none;
            }

            .funded-proposals-table tbody td::before {
                content: attr(data-label);
                color: var(--bs-secondary-color);
                font-weight: 600;
            }

            .funded-proposals-table tbody tr.funded-proposals-state td {
                display: block;
                text-align: center;
            }

            .funded-proposals-table tbody tr.funded-proposals-state td::before {
                content: none;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const endpoint = @json(route('api.penerima_hibah.index'));
            const list = document.getElementById('funded-proposals-list');
            const alertBox = document.getElementById('funded-proposals-alert');
            const paginationInfo = document.getElementById('funded-proposals-pagination-info');
            const previousButton = document.getElementById('funded-proposals-prev');
            const nextButton = document.getElementById('funded-proposals-next');
            const perPage = 10;
            let currentPage = 1;
            let lastPage = 1;
            let isLoading = false;

            const showState = (message) => {
                const row = document.createElement('tr');
                row.className = 'funded-proposals-state';
                const cell = document.createElement('td');
                cell.colSpan = 5;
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

            const renderProposals = (proposals) => {
                if (proposals.length === 0) {
                    showState('Belum ada proposal dengan status Didanai untuk ditampilkan.');
                    return;
                }

                const rows = proposals.map((proposal, index) => {
                    const row = document.createElement('tr');
                    const numberCell = createCell('No.', String(((currentPage - 1) * perPage) + index + 1), 'text-center text-muted');
                    numberCell.dataset.label = '';
                    row.append(
                        numberCell,
                        createCell('Ketua Pengusul', proposal.nama_ketua),
                        createCell('Judul Proposal', proposal.judul, 'fw-semibold'),
                        createCell('Skema', proposal.skema),
                        createCell('Kategori', proposal.kategori)
                    );
                    return row;
                });

                list.replaceChildren(...rows);
            };

            const loadProposals = async (page = 1) => {
                if (isLoading) return;

                isLoading = true;
                alertBox.classList.add('d-none');
                alertBox.textContent = '';
                showState('Memuat daftar penerima hibah...');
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
                        throw new Error('Data penerima hibah tidak dapat dibaca. Muat ulang halaman dan coba lagi.');
                    }

                    if (!response.ok) {
                        throw new Error(payload.message || `Daftar penerima hibah gagal dimuat (HTTP ${response.status}).`);
                    }

                    if (!Array.isArray(payload.data)) {
                        throw new Error('Format daftar penerima hibah dari server tidak sesuai.');
                    }

                    currentPage = payload.current_page || page;
                    lastPage = payload.last_page || 1;
                    renderProposals(payload.data);
                    paginationInfo.textContent = payload.total
                        ? `Menampilkan ${payload.from}-${payload.to} dari ${payload.total} penerima hibah`
                        : 'Total 0 penerima hibah';
                } catch (error) {
                    showState('Daftar penerima hibah belum dapat ditampilkan.');
                    alertBox.textContent = error.message || 'Daftar penerima hibah gagal dimuat.';
                    alertBox.classList.remove('d-none');
                    paginationInfo.textContent = 'Daftar gagal dimuat.';
                } finally {
                    isLoading = false;
                    updatePagination();
                }
            };

            previousButton.addEventListener('click', () => loadProposals(currentPage - 1));
            nextButton.addEventListener('click', () => loadProposals(currentPage + 1));
            loadProposals();
        });
    </script>
@endpush
