{{-- E-11: Pembaruan status luaran dan data publikasi --}}
@can('manageOutputs', $detailProposal)
    @php
        $umum = [
            'Draft' => 'Draf', 'Submitted' => 'Dikirim', 'Review' => 'Review', 'Under Review' => 'Dalam Review',
            'Accepted' => 'Diterima', 'Published' => 'Terbit', 'Revisi' => 'Revisi', 'Ditolak' => 'Ditolak',
        ];
        $pilihanStatus = [
            'jurnal' => $umum,
            'manuskrip' => $umum,
            'paten' => [
                'Pending' => 'Menunggu', 'Terdaftar' => 'Terdaftar', 'Granted' => 'Diberikan',
                'Published' => 'Terbit', 'Revisi' => 'Revisi', 'Ditolak' => 'Ditolak',
            ],
        ];
    @endphp

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="fw-bold text-primary mb-0"><i class="bi bi-arrow-repeat me-2"></i>Status Luaran dan Publikasi</h6>
        </div>
        <div class="card-body">
            @forelse ($detailProposal->outputs as $output)
                @php
                    $doi = $output->doi;
                    $url = $output->url;
                    // Data lama hanya tersimpan di url_or_doi, isi ulang agar tidak terhapus saat disimpan.
                    if (! $doi && ! $url && $output->url_or_doi) {
                        if (str_starts_with($output->url_or_doi, '10.')) {
                            $doi = $output->url_or_doi;
                        } else {
                            $url = $output->url_or_doi;
                        }
                    }
                    $status = $output->status === 'Registered' ? 'Terdaftar' : $output->status;
                @endphp

                <div class="border rounded p-3 mb-3">
                    <div class="fw-semibold text-break">{{ $output->title }}</div>
                    <small class="text-muted d-block mb-2">{{ ucfirst($output->type) }}</small>

                    <form class="row g-2 form-status-luaran" method="POST"
                        action="{{ route('dosen.proposal.outputs.update', [$detailProposal, $output]) }}">
                        @csrf
                        @method('PUT')

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="status-{{ $output->id }}">Status</label>
                            <select class="form-select" id="status-{{ $output->id }}" name="status" required>
                                <option value="">Pilih status</option>
                                @foreach ($pilihanStatus[$output->type] ?? $umum as $value => $label)
                                    <option value="{{ $value }}" @selected(strcasecmp((string) $status, $value) === 0)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="tanggal-{{ $output->id }}">Tanggal terbit</label>
                            <input type="date" class="form-control" id="tanggal-{{ $output->id }}" name="publication_date"
                                value="{{ $output->publication_date?->format('Y-m-d') }}" min="1900-01-01"
                                max="{{ now()->format('Y-m-d') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="doi-{{ $output->id }}">DOI</label>
                            <input type="text" class="form-control" id="doi-{{ $output->id }}" name="doi"
                                value="{{ $doi }}" maxlength="255" placeholder="10.1234/abcd">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="url-{{ $output->id }}">Tautan</label>
                            <input type="url" class="form-control" id="url-{{ $output->id }}" name="url"
                                value="{{ $url }}" maxlength="2048" placeholder="https://...">
                        </div>

                        <div class="col-12">
                            <div class="alert alert-danger small py-2 mb-2 d-none pesan-luaran" role="alert"></div>
                            <button type="submit" class="btn btn-success btn-sm fw-semibold">Simpan</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm tombol-riwayat"
                                data-url="{{ route('dosen.proposal.outputs.history', [$detailProposal, $output]) }}">
                                Lihat Riwayat
                            </button>
                        </div>
                    </form>
                    <ul class="small text-muted mt-2 mb-0 d-none daftar-riwayat"></ul>
                </div>
            @empty
                <p class="text-muted small mb-0">Belum ada luaran.</p>
            @endforelse
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('.form-status-luaran').forEach((form) => {
                    const alertBox = form.querySelector('.pesan-luaran');
                    const submit = form.querySelector('button[type="submit"]');
                    const showError = (message) => {
                        alertBox.textContent = message;
                        alertBox.classList.remove('d-none');
                    };

                    form.addEventListener('submit', async (event) => {
                        event.preventDefault();
                        alertBox.classList.add('d-none');

                        const data = new FormData(form);
                        if (data.get('status') === 'Published' && !data.get('doi').trim() && !data.get('url').trim()) {
                            showError('Status Terbit wajib disertai DOI atau tautan.');
                            return;
                        }

                        submit.disabled = true;
                        try {
                            const response = await fetch(form.action, {
                                method: 'POST',
                                body: data,
                                credentials: 'same-origin',
                                headers: { Accept: 'application/json' },
                            });
                            const result = await response.json().catch(() => ({}));
                            if (!response.ok) {
                                const validation = [...new Set(Object.values(result.errors || {}).flat())].join(' ');
                                throw new Error(validation || result.message || `Gagal menyimpan (HTTP ${response.status}).`);
                            }
                            window.location.reload();
                        } catch (error) {
                            showError(error.message);
                            submit.disabled = false;
                        }
                    });

                    const historyButton = form.querySelector('.tombol-riwayat');
                    const historyList = form.parentElement.querySelector('.daftar-riwayat');

                    historyButton.addEventListener('click', async () => {
                        alertBox.classList.add('d-none');
                        try {
                            const response = await fetch(historyButton.dataset.url, { headers: { Accept: 'application/json' } });
                            if (!response.ok) throw new Error(`Riwayat gagal dimuat (HTTP ${response.status}).`);
                            const result = await response.json();

                            const lines = result.data.map((log) => {
                                const item = document.createElement('li');
                                const waktu = new Date(log.created_at).toLocaleString('id-ID');
                                const { status_lama: lama, status_baru: baru } = log.properties || {};
                                item.textContent = lama !== baru
                                    ? `${waktu}: status ${lama || '-'} menjadi ${baru || '-'}`
                                    : `${waktu}: data publikasi diperbarui`;
                                return item;
                            });
                            if (lines.length === 0) {
                                const item = document.createElement('li');
                                item.textContent = 'Belum ada riwayat.';
                                lines.push(item);
                            }
                            historyList.replaceChildren(...lines);
                            historyList.classList.remove('d-none');
                        } catch (error) {
                            showError(error.message);
                        }
                    });
                });
            });
        </script>
    @endpush
@endcan
