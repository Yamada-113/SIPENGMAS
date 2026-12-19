@php
    $jalur = $detailProposal->kategori === 'Penelitian' ? 'Penelitian' : 'Pengabdian';
    $isFunded = (int) $detailProposal->status_progress === 4
        && $detailProposal->status_keputusan === 'Didanai';
    $canDownloadPengesahan = Auth::user()->can('downloadPengesahan', $detailProposal);
@endphp

@if ($isFunded && $canDownloadPengesahan)
<div class="card shadow-sm border-0 mb-3">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold text-primary mb-0">
            <i class="bi bi-eye me-2"></i>Pratinjau Lembar Pengesahan
        </h6>
    </div>
    <div class="card-body">
        @if ($penandaTangan)
            <div class="border rounded p-3 text-center bg-light">
                <div class="small">Menyetujui,</div>
                <div class="small fw-semibold">{{ $penandaTangan->role }}</div>
                <div style="height: 40px;"></div>
                <div class="fw-bold text-decoration-underline text-break">{{ $penandaTangan->name }}</div>
                <div class="small">NIP/LIK. {{ $penandaTangan->nidn ?? '-' }}</div>
            </div>
            <div class="form-text">Penanda tangan jalur {{ $jalur }}.</div>
        @else
            <div class="alert alert-warning small mb-0" role="alert">
                Lembar pengesahan belum dapat diterbitkan karena belum ada akun Wakil Dekan aktif
                untuk jalur {{ $jalur }}. Silakan hubungi Admin.
            </div>
        @endif
    </div>
</div>

<div class="mb-5">
    @if ($penandaTangan)
        <a href="{{ route('dosen.proposal.export_pdf', $detailProposal->id) }}"
            class="btn btn-success btn-lg px-3 w-100 fw-bold shadow-sm">
            <i class="bi bi-file-earmark-pdf-fill me-2"></i>Download Lembar Pengesahan
        </a>
    @else
        <button type="button" class="btn btn-secondary btn-lg px-3 w-100 fw-bold shadow-sm"
            disabled>
            <i class="bi bi-file-earmark-pdf-fill me-2"></i>Download Lembar Pengesahan
        </button>
    @endif
</div>
@endif