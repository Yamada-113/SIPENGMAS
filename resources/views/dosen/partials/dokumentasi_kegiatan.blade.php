@php
    $dokumentasi = $detailProposal->activityDocuments;
    $didanai = $detailProposal->status_keputusan === 'Didanai';
@endphp

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold text-primary mb-0">
            <i class="bi bi-images me-2"></i>Dokumentasi Kegiatan
        </h6>
        <span class="badge bg-danger">Wajib</span>
    </div>
    <div class="card-body">
        @if ($dokumentasi->isEmpty())
            <div class="alert alert-warning small">
                Belum ada dokumentasi. Minimal 1 berkas wajib diunggah sebelum kegiatan dapat ditandai selesai.
            </div>
        @else
            <ul class="list-group mb-3">
                @foreach ($dokumentasi as $doc)
                    <li class="list-group-item d-flex align-items-center gap-2">
                        <i class="bi {{ $doc->mime_type === 'application/pdf' ? 'bi-file-earmark-pdf text-danger' : 'bi-file-earmark-image text-primary' }} fs-5"></i>
                        <div class="text-break flex-grow-1 min-w-0">
                            <div class="small fw-semibold">{{ $doc->original_name }}</div>
                            <small class="text-muted">{{ number_format($doc->file_size / 1048576, 2, ',', '.') }} MB</small>
                        </div>
                        @can('downloadActivityDocument', $detailProposal)
                            <a class="btn btn-sm btn-outline-primary flex-shrink-0"
                                href="{{ route('dosen.proposal.activity_documents.download', [$detailProposal, $doc]) }}"
                                aria-label="Unduh {{ $doc->original_name }}">
                                <i class="bi bi-download"></i>
                            </a>
                        @endcan
                    </li>
                @endforeach
            </ul>
        @endif

        @can('uploadActivityDocument', $detailProposal)
            @if ($didanai)
                <form action="{{ route('dosen.proposal.activity_documents.store', $detailProposal) }}"
                    method="POST" enctype="multipart/form-data">
                    @csrf
                    <label for="dokumentasi-files" class="form-label fw-semibold">
                        Pilih Berkas <span class="text-danger">*</span>
                    </label>
                    <input type="file" id="dokumentasi-files" name="files[]" class="form-control"
                        accept=".jpg,.jpeg,.png,.pdf" multiple required>
                    <div class="form-text">JPG, PNG, atau PDF. Maksimal 5 MB per berkas.</div>

                    @if ($errors->has('files') || $errors->has('files.*'))
                        <div class="alert alert-danger small py-2 mt-2">
                            {{ $errors->first('files') ?: $errors->first('files.*') }}
                        </div>
                    @endif

                    <div id="dokumentasi-error" class="alert alert-danger small py-2 mt-2 d-none" role="alert"></div>
                    <div id="dokumentasi-preview" class="row g-2 mt-1"></div>

                    <button type="submit" id="dokumentasi-submit" class="btn btn-primary fw-bold w-100 mt-3">
                        <i class="bi bi-upload me-1"></i>Unggah Dokumentasi
                    </button>
                </form>
            @else
                <div class="alert alert-secondary small mb-0">
                    Dokumentasi dapat diunggah setelah proposal Didanai.
                </div>
            @endif
        @endcan

        @if ($didanai && $detailProposal->activity_completed_at)
            <div class="alert alert-success small mt-3 mb-0">
                Kegiatan selesai pada {{ $detailProposal->activity_completed_at->translatedFormat('d M Y, H:i') }}.
            </div>
        @elseif ($didanai)
            @can('completeActivity', $detailProposal)
                <form action="{{ route('dosen.proposal.activity.complete', $detailProposal) }}" method="POST" class="mt-3">
                    @csrf
                    @error('activity_completion')
                        <div class="alert alert-danger small">{{ $message }}</div>
                    @enderror
                    <button type="submit" class="btn btn-success fw-bold w-100">
                        <i class="bi bi-check-circle me-1"></i>Tandai Kegiatan Selesai
                    </button>
                </form>
            @endcan
        @endif
    </div>
</div>

<script>
    (function () {
        const input = document.getElementById('dokumentasi-files');
        if (!input) return;

        const preview = document.getElementById('dokumentasi-preview');
        const errorBox = document.getElementById('dokumentasi-error');
        const submit = document.getElementById('dokumentasi-submit');

        input.addEventListener('change', function () {
            preview.replaceChildren();
            let error = '';

            Array.from(input.files).forEach(function (file) {
                if (!/\.(jpe?g|png|pdf)$/i.test(file.name)) {
                    error = file.name + ': format harus JPG, PNG, atau PDF.';
                } else if (file.size > 5 * 1024 * 1024) {
                    error = file.name + ': ukuran maksimal 5 MB.';
                }

                const col = document.createElement('div');
                col.className = 'col-6';
                const box = document.createElement('div');
                box.className = 'border rounded p-2 text-center h-100';

                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.className = 'img-fluid rounded mb-1';
                    img.style.height = '90px';
                    img.style.objectFit = 'cover';
                    box.appendChild(img);
                } else {
                    const icon = document.createElement('i');
                    icon.className = 'bi bi-file-earmark-pdf text-danger d-block fs-1';
                    box.appendChild(icon);
                }

                const name = document.createElement('small');
                name.className = 'd-block text-break';
                name.textContent = file.name;
                box.appendChild(name);
                col.appendChild(box);
                preview.appendChild(col);
            });

            errorBox.textContent = error;
            errorBox.classList.toggle('d-none', !error);
            submit.disabled = Boolean(error);
        });
    })();
</script>