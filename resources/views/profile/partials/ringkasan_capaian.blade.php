{{-- H-01: Ringkasan capaian pengusul --}}
@if (str_contains(auth()->user()->role ?? '', 'Dosen'))
    <div class="mb-4">
        <div id="ringkasan-alert" class="alert alert-danger small d-none" role="alert"></div>
        <div class="row g-3">
            @foreach ([
                'proposal_diajukan' => ['Proposal Diajukan', 'bi-send', 'primary'],
                'proposal_didanai' => ['Proposal Didanai', 'bi-cash-coin', 'success'],
                'laporan_terkumpul' => ['Laporan Terkumpul', 'bi-file-earmark-check', 'info'],
                'luaran' => ['Luaran', 'bi-award', 'warning'],
            ] as $key => [$label, $icon, $color])
                <div class="col-6 col-lg-3">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <i class="bi {{ $icon }} fs-2 text-{{ $color }}"></i>
                            <div>
                                <div class="fs-4 fw-bold" data-ringkasan="{{ $key }}">...</div>
                                <div class="small text-muted">{{ $label }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- H-02: Rincian pendanaan per skema dan tahun --}}
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-wallet2 me-2"></i>Total Pendanaan</h6>
                <span class="fs-5 fw-bold text-success" id="pendanaan-total">...</span>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    @foreach (['skema' => 'Skema', 'tahun' => 'Tahun'] as $group => $title)
                        <div class="col-md-6">
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>{{ $title }}</th>
                                            <th class="text-center">Proposal</th>
                                            <th class="text-end">Pendanaan</th>
                                        </tr>
                                    </thead>
                                    <tbody id="pendanaan-{{ $group }}">
                                        <tr><td colspan="3" class="text-center text-muted">Memuat...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', async () => {
                const fields = document.querySelectorAll('[data-ringkasan]');
                const total = document.getElementById('pendanaan-total');

                const isiTabel = (group, rows) => {
                    const body = document.getElementById(`pendanaan-${group}`);
                    body.replaceChildren();

                    if (!rows.length) {
                        const cell = body.insertRow().insertCell();
                        cell.colSpan = 3;
                        cell.className = 'text-center text-muted';
                        cell.textContent = 'Belum ada pendanaan';
                        return;
                    }

                    rows.forEach((row) => {
                        const tr = body.insertRow();
                        tr.insertCell().textContent = row[group] ?? '-';

                        const jumlah = tr.insertCell();
                        jumlah.className = 'text-center';
                        jumlah.textContent = row.jumlah_proposal;

                        const dana = tr.insertCell();
                        dana.className = 'text-end text-nowrap';
                        dana.textContent = row.total_pendanaan_format;
                    });
                };

                try {
                    const response = await fetch(@json(route('api.profile.ringkasan_capaian.index')), {
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    const result = await response.json();

                    fields.forEach((field) => {
                        field.textContent = result.ringkasan[field.dataset.ringkasan] ?? 0;
                    });

                    total.textContent = result.ringkasan.total_pendanaan_format;
                    isiTabel('skema', result.ringkasan.rincian_pendanaan.per_skema);
                    isiTabel('tahun', result.ringkasan.rincian_pendanaan.per_tahun);
                } catch (error) {
                    console.error(error);
                    fields.forEach((field) => { field.textContent = '-'; });
                    total.textContent = '-';
                    ['skema', 'tahun'].forEach((group) => {
                        document.getElementById(`pendanaan-${group}`).innerHTML =
                            '<tr><td colspan="3" class="text-center text-muted">-</td></tr>';
                    });
                    const alertBox = document.getElementById('ringkasan-alert');
                    alertBox.textContent = 'Ringkasan capaian gagal dimuat. Coba muat ulang halaman.';
                    alertBox.classList.remove('d-none');
                }
            });
        </script>
    @endpush
@endif
