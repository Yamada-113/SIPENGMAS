@extends('layouts.app')

@section('title', 'Antrean Pengesahan ' . (auth()->user()?->role ?? 'Wakil Dekan 3'))

@section('content')
    <div class="container">
        <div class="mb-4">
            <span class="badge rounded-pill text-bg-success mb-2">{{ auth()->user()?->role ?? 'Wakil Dekan 3' }}</span>
            <h1 class="h3 fw-bold mb-2">Antrean Pengesahan</h1>
            <p class="text-muted mb-0">
                @if (auth()->user()?->role === 'Wakil Dekan Penelitian')
                    Proposal jalur Penelitian yang sudah Didanai dan menunggu pengesahan.
                @else
                    Proposal yang sudah Didanai dan menunggu pengesahan sesuai jalur kegiatan.
                @endif
            </p>
        </div>

        <section class="card shadow-sm border-0" aria-labelledby="signature-queue-heading">
            <div class="card-header bg-white border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 py-3">
                <div>
                    <h2 class="h5 fw-bold mb-1" id="signature-queue-heading">Daftar Proposal</h2>
                    <p class="small text-muted mb-0">
                        Penanda tangan mengikuti data lembar pengesahan proposal dan tidak dialihkan ke pejabat lain.
                    </p>
                </div>
                <span class="badge rounded-pill text-bg-warning px-3 py-2">Menunggu Pengesahan</span>
            </div>

            <div id="signature-queue-alert" class="alert alert-danger d-none m-3 mb-0" role="alert"
                aria-live="assertive"></div>

            <div class="table-responsive signature-queue-table-wrap">
                <table class="table table-hover align-middle mb-0 signature-queue-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center">No.</th>
                            <th scope="col">Ketua Pengusul</th>
                            <th scope="col">Judul Proposal</th>
                            <th scope="col">Skema</th>
                            <th scope="col">Jalur Kegiatan</th>
                            <th scope="col">Penanda Tangan</th>
                        </tr>
                    </thead>
                    <tbody id="signature-queue-list" aria-live="polite">
                        <tr class="signature-queue-state">
                            <td colspan="6" class="text-center text-muted py-5">Memuat antrean pengesahan...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-light d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <small class="text-muted" id="signature-queue-pagination-info" aria-live="polite">Memuat antrean...</small>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="signature-queue-prev" disabled>
                        Sebelumnya
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="signature-queue-next" disabled>
                        Berikutnya
                    </button>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('styles')
    <style>
        .signature-queue-table {
            table-layout: fixed;
            width: 100%;
        }

        .signature-queue-table th:first-child,
        .signature-queue-table td:first-child {
            width: 4rem;
        }

        .signature-queue-table th,
        .signature-queue-table td {
            overflow-wrap: anywhere;
        }

        @media (max-width: 575.98px) {
            .signature-queue-table-wrap {
                overflow-x: visible;
            }

            .signature-queue-table thead {
                display: none;
            }

            .signature-queue-table,
            .signature-queue-table tbody,
            .signature-queue-table tbody tr,
            .signature-queue-table tbody td {
                display: block;
                width: 100%;
            }

            .signature-queue-table tbody tr:not(.signature-queue-state) {
                padding: 0.75rem 1rem;
                border-bottom: 1px solid var(--bs-border-color);
            }

            .signature-queue-table tbody tr:not(.signature-queue-state):last-child {
                border-bottom: 0;
            }

            .signature-queue-table tbody td {
                display: grid;
                grid-template-columns: 7.5rem minmax(0, 1fr);
                gap: 0.5rem;
                padding: 0.35rem 0.25rem;
                border: 0;
            }

            .signature-queue-table tbody td:first-child {
                display: none;
            }

            .signature-queue-table tbody td::before {
                content: attr(data-label);
                color: var(--bs-secondary-color);
                font-weight: 600;
            }

            .signature-queue-table tbody tr.signature-queue-state td {
                display: block;
                text-align: center;
            }

            .signature-queue-table tbody tr.signature-queue-state td::before {
                content: none;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const endpoint = @json(route('wakil_dekan3.api.antrian_pengesahan'));
            const list = document.getElementById('signature-queue-list');
            const alertBox = document.getElementById('signature-queue-alert');
            const paginationInfo = document.getElementById('signature-queue-pagination-info');
            const previousButton = document.getElementById('signature-queue-prev');
            const nextButton = document.getElementById('signature-queue-next');
            const perPage = 10;
            let currentPage = 1;
            let lastPage = 1;
            let isLoading = false;

            const showState = (message) => {
                const row = document.createElement('tr');
                row.className = 'signature-queue-state';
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

            const createSignerCell = (signer) => {
                const cell = document.createElement('td');
                cell.dataset.label = 'Penanda Tangan';

                const name = document.createElement('div');
                name.className = 'fw-semibold';
                name.textContent = signer?.nama || '-';

                const role = document.createElement('small');
                role.className = 'd-block text-muted';
                role.textContent = signer?.jabatan || 'Pejabat pengesah';

                const nip = document.createElement('small');
                nip.className = 'd-block text-muted';
                nip.textContent = signer?.nip ? `NIP ${signer.nip}` : 'NIP -';

                cell.append(name, role, nip);
                return cell;
            };

            const renderProposals = (proposals) => {
                if (proposals.length === 0) {
                    showState('Belum ada proposal yang menunggu pengesahan.');
                    return;
                }

                const rows = proposals.map((proposal, index) => {
                    const row = document.createElement('tr');
                    const numberCell = createCell('No.', String(((currentPage - 1) * perPage) + index + 1), 'text-center text-muted');
                    numberCell.dataset.label = '';
                    row.append(
                        numberCell,
                        createCell('Ketua Pengusul', proposal.ketua),
                        createCell('Judul Proposal', proposal.judul, 'fw-semibold'),
                        createCell('Skema', proposal.skema),
                        createCell('Jalur Kegiatan', proposal.jalur_pengesahan),
                        createSignerCell(proposal.penanda_tangan)
                    );
                    return row;
                });

                list.replaceChildren(...rows);
            };

            const loadQueue = async (page = 1) => {
                if (isLoading) return;

                isLoading = true;
                alertBox.classList.add('d-none');
                alertBox.textContent = '';
                showState('Memuat antrean pengesahan...');
                paginationInfo.textContent = 'Memuat antrean...';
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
                        throw new Error('Data antrean pengesahan tidak dapat dibaca. Muat ulang halaman dan coba lagi.');
                    }

                    if (!response.ok) {
                        throw new Error(payload.message || `Antrean pengesahan gagal dimuat (HTTP ${response.status}).`);
                    }

                    if (!Array.isArray(payload.data)) {
                        throw new Error('Format antrean pengesahan dari server tidak sesuai.');
                    }

                    currentPage = payload.current_page || page;
                    lastPage = payload.last_page || 1;
                    renderProposals(payload.data);
                    paginationInfo.textContent = payload.total
                        ? `Menampilkan ${payload.from}-${payload.to} dari ${payload.total} proposal`
                        : 'Total 0 proposal';
                } catch (error) {
                    showState('Antrean pengesahan belum dapat ditampilkan.');
                    alertBox.textContent = error.message || 'Antrean pengesahan gagal dimuat.';
                    alertBox.classList.remove('d-none');
                    paginationInfo.textContent = 'Antrean gagal dimuat.';
                } finally {
                    isLoading = false;
                    updatePagination();
                }
            };

            previousButton.addEventListener('click', () => loadQueue(currentPage - 1));
            nextButton.addEventListener('click', () => loadQueue(currentPage + 1));
            loadQueue();
        });
    </script>
@endpush
