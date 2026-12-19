@php
    $jurnalTersimpan = $detailProposal->outputs()->where('type', 'jurnal')->orderBy('id')->get();
    $adaLaporan = $detailProposal->progressReports->isNotEmpty();

    $baris = old('journals');
    if (! is_array($baris) || $baris === []) {
        $baris = $jurnalTersimpan->map(fn ($j) => $j->only(['title', 'journal_name', 'status', 'url_or_doi']))->all();
    }
    if ($baris === []) {
        $baris = [[]];
    }
    $opsiStatus = ['Draft', 'Submitted', 'Accepted', 'Published'];
@endphp

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-journal-richtext me-2"></i>Luaran Jurnal</h6>
    </div>
    <div class="card-body">
        @error('journals')
            <div class="alert alert-danger small py-2">{{ $message }}</div>
        @enderror

        @can('manageOutputs', $detailProposal)
            @if ($adaLaporan)
                <form action="{{ route('dosen.proposal.outputs.journals.update', $detailProposal) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div id="journal-list">
                        @foreach ($baris as $i => $jurnal)
                            <div class="journal-row border rounded p-3 mb-3">
                                <div class="row g-2">
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold w-100 mb-0">Judul Artikel <span class="text-danger">*</span>
                                            <input type="text" name="journals[{{ $i }}][title]" value="{{ $jurnal['title'] ?? '' }}"
                                                class="form-control mt-1 @error("journals.$i.title") is-invalid @enderror" maxlength="255" required>
                                        </label>
                                        @error("journals.$i.title") <div class="text-danger small">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label small fw-semibold w-100 mb-0">Nama Jurnal <span class="text-danger">*</span>
                                            <input type="text" name="journals[{{ $i }}][journal_name]" value="{{ $jurnal['journal_name'] ?? '' }}"
                                                class="form-control mt-1 @error("journals.$i.journal_name") is-invalid @enderror" maxlength="255" required>
                                        </label>
                                        @error("journals.$i.journal_name") <div class="text-danger small">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-4">
                                        @php
                                            $status = $jurnal['status'] ?? '';
                                            $opsi = $status !== '' && ! in_array($status, $opsiStatus) ? [...$opsiStatus, $status] : $opsiStatus;
                                        @endphp
                                        <label class="form-label small fw-semibold w-100 mb-0">Status Terbit <span class="text-danger">*</span>
                                            <select name="journals[{{ $i }}][status]"
                                                class="form-select mt-1 @error("journals.$i.status") is-invalid @enderror" required>
                                                <option value="">Pilih status</option>
                                                @foreach ($opsi as $o)
                                                    <option value="{{ $o }}" @selected($status === $o)>{{ $o }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        @error("journals.$i.status") <div class="text-danger small">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold w-100 mb-0">Tautan atau DOI <span class="text-danger">*</span>
                                            <input type="text" name="journals[{{ $i }}][url_or_doi]" value="{{ $jurnal['url_or_doi'] ?? '' }}"
                                                class="form-control mt-1 @error("journals.$i.url_or_doi") is-invalid @enderror"
                                                maxlength="2048" placeholder="https://... atau 10.xxxx/..." required>
                                        </label>
                                        @error("journals.$i.url_or_doi") <div class="text-danger small">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger mt-2 remove-journal">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" id="add-journal" class="btn btn-outline-primary btn-sm mb-3">
                        <i class="bi bi-plus-lg me-1"></i>Tambah Jurnal
                    </button>
                    <div class="form-text mb-2">Maksimal 5 jurnal. Perubahan baru tersimpan setelah klik Simpan.</div>
                    <button type="submit" class="btn btn-primary fw-bold w-100">
                        <i class="bi bi-save me-1"></i>Simpan Luaran Jurnal
                    </button>
                </form>
            @else
                <div class="alert alert-warning small mb-0">Unggah laporan kemajuan terlebih dahulu untuk mencatat luaran jurnal.</div>
            @endif
        @else
            @forelse ($jurnalTersimpan as $j)
                <div class="border rounded p-2 mb-2 small text-break">
                    <div class="fw-semibold">{{ $j->title }}</div>
                    <div class="text-muted">{{ $j->journal_name }} | {{ $j->status }}</div>
                    <div>{{ $j->url_or_doi }}</div>
                </div>
            @empty
                <p class="text-muted small mb-0">Belum ada luaran jurnal.</p>
            @endforelse
        @endcan
    </div>
</div>

<script>
    (function () {
        const list = document.getElementById('journal-list');
        const add = document.getElementById('add-journal');
        if (!list || !add) return;

        let next = Math.max(...Array.from(list.querySelectorAll('input[name]'),
            el => Number(el.name.match(/\d+/)[0]))) + 1;

        const refresh = () => {
            const rows = list.querySelectorAll('.journal-row');
            add.disabled = rows.length >= 5;
            rows.forEach(row => row.querySelector('.remove-journal').disabled = rows.length === 1);
        };

        add.addEventListener('click', () => {
            const row = list.querySelector('.journal-row').cloneNode(true);
            row.querySelectorAll('[name]').forEach(el => {
                el.name = el.name.replace(/\d+/, next);
                el.value = '';
                el.classList.remove('is-invalid');
            });
            row.querySelectorAll('div.text-danger').forEach(el => el.remove());
            list.appendChild(row);
            next++;
            refresh();
        });

        list.addEventListener('click', event => {
            const button = event.target.closest('.remove-journal');
            if (!button) return;
            button.closest('.journal-row').remove();
            refresh();
        });

        refresh();
    })();
</script>