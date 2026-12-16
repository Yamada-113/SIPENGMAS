<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold text-primary mb-0">
            <i class="bi bi-file-earmark-pdf me-2"></i>Bukti Surat Tugas
        </h6>
    </div>
    <div class="card-body">
        @if ($detailProposal->assignmentLetter)
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <div class="min-w-0 text-break">
                    <div class="fw-semibold small">{{ $detailProposal->assignmentLetter->original_name }}</div>
                    <small class="text-muted">
                        {{ number_format($detailProposal->assignmentLetter->file_size / 1048576, 2, ',', '.') }} MB
                    </small>
                </div>
                @can('downloadAssignmentLetter', $detailProposal)
                    <a href="{{ route('dosen.proposal.assignment_letter.download', $detailProposal) }}"
                        class="btn btn-sm btn-outline-primary flex-shrink-0">
                        <i class="bi bi-download me-1"></i>Unduh
                    </a>
                @endcan
            </div>
        @else
            <p class="text-muted small">Belum ada bukti surat tugas.</p>
        @endif

        @can('uploadAssignmentLetter', $detailProposal)
            @if ($detailProposal->contract)
                <form action="{{ route('dosen.proposal.assignment_letter.store', $detailProposal) }}"
                    method="POST" enctype="multipart/form-data">
                    @csrf
                    <label for="file-surat-tugas" class="form-label fw-semibold">Unggah Surat Tugas PDF</label>
                    <input type="file" id="file-surat-tugas" name="file_surat_tugas"
                        class="form-control @error('file_surat_tugas') is-invalid @enderror"
                        accept="application/pdf,.pdf" required>
                    @error('file_surat_tugas')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">PDF, maksimal 5 MB. Unggahan baru akan mengganti berkas sebelumnya.</div>
                    <button type="submit" class="btn btn-primary fw-bold w-100 mt-3">
                        <i class="bi bi-upload me-1"></i>Simpan Surat Tugas
                    </button>
                </form>
            @else
                <div class="alert alert-secondary small mb-0">
                    Surat tugas dapat diunggah setelah dokumen kontrak tersedia.
                </div>
            @endif
        @endif
    </div>
</div>
