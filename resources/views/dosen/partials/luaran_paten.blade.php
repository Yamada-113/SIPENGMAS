@php
    $patenTersimpan = $detailProposal->outputs()->where('type', 'paten')->orderBy('id')->get();
    $adaLaporan = $detailProposal->progressReports->isNotEmpty();
    $barisPaten = old('patents');
    if (! is_array($barisPaten) || $barisPaten === []) {
        $barisPaten = $patenTersimpan
            ->map(fn ($item) => [
                'title' => $item->title,
                'registration_number' => $item->journal_name,
                'status' => $item->status,
            ])
            ->all();
    }
    if ($barisPaten === []) {
        $barisPaten = [[]];
    }
@endphp

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold text-primary mb-0">
            <i class="bi bi-award me-2"></i>Luaran Paten
        </h6>
    </div>
    <div class="card-body">
        @error('patents')
            <div class="alert alert-danger small py-2">{{ $message }}</div>
        @enderror

        @can('manageOutputs', $detailProposal)
            @if ($adaLaporan)
                <form action="{{ route('dosen.proposal.outputs.patents.update', $detailProposal) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div id="patent-list">
                        @foreach ($barisPaten as $index => $item)
                            <div class="patent-row border rounded p-3 mb-3">
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold w-100 mb-0">
                                        Judul Paten atau Paten Sederhana <span class="text-danger">*</span>
                                        <input type="text" name="patents[{{ $index }}][title]"
                                            value="{{ $item['title'] ?? '' }}"
                                            class="form-control mt-1 @error("patents.$index.title") is-invalid @enderror"
                                            maxlength="255" required>
                                    </label>
                                    @error("patents.$index.title")
                                        <div class="text-danger small">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold w-100 mb-0">
                                        Nomor Pendaftaran <span class="text-danger">*</span>
                                        <input type="text" name="patents[{{ $index }}][registration_number]"
                                            value="{{ $item['registration_number'] ?? '' }}"
                                            class="form-control mt-1 @error("patents.$index.registration_number") is-invalid @enderror"
                                            maxlength="100" placeholder="Contoh: IDP000123456" required>
                                    </label>
                                    @error("patents.$index.registration_number")
                                        <div class="text-danger small">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div>
                                    <label class="form-label small fw-semibold w-100 mb-0">
                                        Status <span class="text-danger">*</span>
                                        <input type="text" name="patents[{{ $index }}][status]"
                                            value="{{ $item['status'] ?? '' }}"
                                            class="form-control mt-1 @error("patents.$index.status") is-invalid @enderror"
                                            maxlength="100" placeholder="Contoh: Terdaftar atau Granted" required>
                                    </label>
                                    @error("patents.$index.status")
                                        <div class="text-danger small">{{ $message }}</div>
                                    @enderror
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger mt-2 remove-patent">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" id="add-patent" class="btn btn-outline-primary btn-sm mb-3">
                        <i class="bi bi-plus-lg me-1"></i>Tambah Paten
                    </button>
                    <div class="form-text mb-2">Maksimal 5 luaran paten. Perubahan tersimpan setelah klik Simpan.</div>
                    <button type="submit" class="btn btn-primary fw-bold w-100">
                        <i class="bi bi-save me-1"></i>Simpan Luaran Paten
                    </button>
                </form>
            @else
                <div class="alert alert-warning small mb-0">
                    Unggah laporan kemajuan terlebih dahulu untuk mencatat luaran paten.
                </div>
            @endif
        @else
            @forelse ($patenTersimpan as $item)
                <div class="border rounded p-2 mb-2 small text-break">
                    <div class="fw-semibold">{{ $item->title }}</div>
                    <div class="text-muted">Nomor pendaftaran: {{ $item->journal_name }}</div>
                    <div class="text-muted">Status: {{ $item->status }}</div>
                </div>
            @empty
                <p class="text-muted small mb-0">Belum ada luaran paten.</p>
            @endforelse
        @endcan
    </div>
</div>

<script>
    (function () {
        const list = document.getElementById('patent-list');
        const add = document.getElementById('add-patent');
        if (!list || !add) return;

        let next = Math.max(...Array.from(list.querySelectorAll('[name]'),
            element => Number(element.name.match(/\d+/)[0]))) + 1;

        const refresh = () => {
            const rows = list.querySelectorAll('.patent-row');
            add.disabled = rows.length >= 5;
            rows.forEach(row => row.querySelector('.remove-patent').disabled = rows.length === 1);
        };

        add.addEventListener('click', () => {
            if (list.querySelectorAll('.patent-row').length >= 5) return;
            const row = list.querySelector('.patent-row').cloneNode(true);
            row.querySelectorAll('[name]').forEach(element => {
                element.name = element.name.replace(/patents\[\d+\]/, 'patents[' + next + ']');
                element.value = '';
                element.classList.remove('is-invalid');
            });
            row.querySelectorAll('.text-danger').forEach(element => element.remove());
            list.appendChild(row);
            next++;
            refresh();
        });

        list.addEventListener('click', event => {
            const button = event.target.closest('.remove-patent');
            if (!button) return;
            button.closest('.patent-row').remove();
            refresh();
        });

        refresh();
    })();
</script>
