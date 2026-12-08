@php
    $proposalDocuments = $lampiran->where('kategori', 'dokumen');
    $proposalFileSize = $detailProposal->file_proposal_size;

    if ($proposalFileSize === null && $detailProposal->file_proposal) {
        $proposalDisk = \Illuminate\Support\Facades\Storage::disk('local');
        if ($proposalDisk->exists($detailProposal->file_proposal)) {
            $proposalFileSize = $proposalDisk->size($detailProposal->file_proposal);
        }
    }
@endphp

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold text-primary mb-0">
            <i class="bi bi-file-earmark-pdf me-2"></i>Dokumen Proposal
        </h6>
    </div>
    <div class="card-body">
        <div class="d-grid">
            <a href="{{ route('proposal.file.show', $detailProposal) }}" target="_blank"
                class="btn btn-outline-primary fw-bold py-2 border-2">
                <i class="bi bi-download me-2"></i>Unduh File Proposal
            </a>
        </div>
        <div class="mt-2 text-center">
            <div class="small fw-semibold text-break">
                {{ $detailProposal->file_proposal_original_name ?: 'Berkas proposal' }}
            </div>
            @if ($proposalFileSize)
                <small class="text-muted">
                    {{ number_format($proposalFileSize / 1048576, 2, ',', '.') }} MB
                    ({{ number_format($proposalFileSize, 0, ',', '.') }} byte)
                </small>
            @endif
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold text-primary mb-0">
            <i class="bi bi-paperclip me-2"></i>Dokumen Lampiran
        </h6>
        <span class="badge bg-secondary">{{ $proposalDocuments->count() }} berkas</span>
    </div>
    <div class="card-body">
        @forelse ($proposalDocuments as $item)
            <div class="d-grid gap-2 mb-2">
                <a href="{{ route('proposal.attachment.show', [$item->proposal_id, $item->id]) }}" target="_blank"
                    class="btn btn-light btn-sm text-dark text-start text-break border-0">
                    <i class="bi bi-download me-2 text-primary"></i>Unduh {{ $item->judul }}
                </a>
            </div>
        @empty
            <div class="text-center py-4 bg-light rounded border border-dashed">
                <p class="text-muted small mb-0">Belum ada dokumen lampiran.</p>
            </div>
        @endforelse
    </div>
</div>
