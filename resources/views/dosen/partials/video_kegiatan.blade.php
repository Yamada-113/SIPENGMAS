<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold text-primary mb-0">
            <i class="bi bi-camera-video me-2"></i>Video Kegiatan
        </h6>
    </div>
    <div class="card-body">
        @if ($detailProposal->video_url)
            <a href="{{ $detailProposal->video_url }}" target="_blank" rel="noopener noreferrer"
                class="btn btn-light btn-sm border text-start text-break w-100 mb-3">
                <i class="bi bi-box-arrow-up-right me-1"></i>{{ $detailProposal->video_url }}
            </a>
        @else
            <p class="text-muted small">Belum ada tautan video kegiatan.</p>
        @endif

        @can('updateActivityVideo', $detailProposal)
            @if ($detailProposal->status_keputusan === 'Didanai')
                <form action="{{ route('dosen.proposal.video.update', $detailProposal) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <label for="video_url" class="form-label fw-semibold">Tautan Video Google Drive</label>
                    <input type="url" id="video_url" name="video_url"
                        class="form-control @error('video_url') is-invalid @enderror"
                        value="{{ old('video_url', $detailProposal->video_url) }}"
                        placeholder="https://drive.google.com/..."
                        pattern="https:\/\/drive\.google\.com\/.+"
                        title="Gunakan tautan yang diawali https://drive.google.com/"
                        maxlength="2048">
                    @error('video_url')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Pastikan akses file di Drive sudah dibagikan.</div>
                    <button type="submit" class="btn btn-primary fw-bold w-100 mt-3">
                        <i class="bi bi-save me-1"></i>Simpan Tautan Video
                    </button>
                </form>
            @else
                <div class="alert alert-secondary small mb-0">
                    Tautan video dapat disimpan setelah proposal Didanai.
                </div>
            @endif
        @endcan
    </div>
</div>