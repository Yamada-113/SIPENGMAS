@php
    $manuskripTersimpan = $detailProposal->outputs()->where('type', 'manuskrip')->orderBy('id')->get();
    $adaLaporan = $detailProposal->progressReports->isNotEmpty();
    $barisManuskrip = old('manuscripts');
    if (! is_array($barisManuskrip) || $barisManuskrip === []) {
        $barisManuskrip = $manuskripTersimpan
            ->map(fn ($item) => $item->only(['title', 'status']))
            ->all();
    }
    if ($barisManuskrip === []) {
        $barisManuskrip = [[]];
    }
@endphp

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold text-primary mb-0">
            <i class="bi bi-file-earmark-text me-2"></i>Luaran Manuskrip
        </h6>
    </div>
    <div class="card-body">
        @error('manuscripts')
            <div class="alert alert-danger small py-2">{{ $message }}</div>
        @enderror

        @can('manageOutputs', $detailProposal)
            @if ($adaLaporan)
                <form action="{{ route('dosen.proposal.outputs.manuscripts.update', $detailProposal) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div id="manuscript-list">
                        @foreach ($barisManuskrip as $index => $item)
                            <div class="manuscript-row border rounded p-3 mb-3">
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold w-100 mb-0">
                                        Judul Manuskrip <span class="text-danger">*</span>
                                        <input type="text" name="manuscripts[{{ $index }}][title]"
                                            value="{{ $item['title'] ?? '' }}"
                                            class="form-control mt-1 @error("manuscripts.$index.title") is-invalid @enderror"
                                            maxlength="255" required>
                                    </label>
                                    @error("manuscripts.$index.title")
                                        <div class="text-danger small">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div>
                                    <label class="form-label small fw-semibold w-100 mb-0">
                                        Status Naskah <span class="text-danger">*</span>
                                        <input type="text" name="manuscripts[{{ $index }}][status]"
                                            value="{{ $item['status'] ?? '' }}"
                                            class="form-control mt-1 @error("manuscripts.$index.status") is-invalid @enderror"
                                            maxlength="100" placeholder="Contoh: Draft, Submitted, atau Published" required>
                                    </label>
                                    @error("manuscripts.$index.status")
                                        <div class="text-danger small">{{ $message }}</div>
                                    @enderror
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger mt-2 remove-manuscript">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" id="add-manuscript" class="btn btn-outline-primary btn-sm mb-3">
                        <i class="bi bi-plus-lg me-1"></i>Tambah Manuskrip
                    </button>
                    <div class="form-text mb-2">Maksimal 5 manuskrip. Perubahan tersimpan setelah klik Simpan.</div>
                    <button type="submit" class="btn btn-primary fw-bold w-100">
                        <i class="bi bi-save me-1"></i>Simpan Luaran Manuskrip
                    </button>
                </form>
            @else
                <div class="alert alert-warning small mb-0">
                    Unggah laporan kemajuan terlebih dahulu untuk mencatat luaran manuskrip.
                </div>
            @endif
        @else
            @forelse ($manuskripTersimpan as $item)
                <div class="border rounded p-2 mb-2 small text-break">
                    <div class="fw-semibold">{{ $item->title }}</div>
                    <div class="text-muted">Status: {{ $item->status }}</div>
                </div>
            @empty
                <p class="text-muted small mb-0">Belum ada luaran manuskrip.</p>
            @endforelse
        @endcan
    </div>
</div>

<script>
    (function () {
        const list = document.getElementById('manuscript-list');
        const add = document.getElementById('add-manuscript');
        if (!list || !add) return;

        let next = Math.max(...Array.from(list.querySelectorAll('[name]'),
            element => Number(element.name.match(/\d+/)[0]))) + 1;

        const refresh = () => {
            const rows = list.querySelectorAll('.manuscript-row');
            add.disabled = rows.length >= 5;
            rows.forEach(row => row.querySelector('.remove-manuscript').disabled = rows.length === 1);
        };

        add.addEventListener('click', () => {
            if (list.querySelectorAll('.manuscript-row').length >= 5) return;
            const row = list.querySelector('.manuscript-row').cloneNode(true);
            row.querySelectorAll('[name]').forEach(element => {
                element.name = element.name.replace(/manuscripts\[\d+\]/, 'manuscripts[' + next + ']');
                element.value = '';
                element.classList.remove('is-invalid');
            });
            row.querySelectorAll('.text-danger').forEach(element => element.remove());
            list.appendChild(row);
            next++;
            refresh();
        });

        list.addEventListener('click', event => {
            const button = event.target.closest('.remove-manuscript');
            if (!button) return;
            button.closest('.manuscript-row').remove();
            refresh();
        });

        refresh();
    })();
</script>
