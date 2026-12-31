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
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', async () => {
                const fields = document.querySelectorAll('[data-ringkasan]');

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
                } catch (error) {
                    console.error(error);
                    fields.forEach((field) => { field.textContent = '-'; });
                    const alertBox = document.getElementById('ringkasan-alert');
                    alertBox.textContent = 'Ringkasan capaian gagal dimuat. Coba muat ulang halaman.';
                    alertBox.classList.remove('d-none');
                }
            });
        </script>
    @endpush
@endif
