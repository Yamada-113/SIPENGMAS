@extends('layouts.app')

@section('title', 'Pengaturan Tenggat Laporan')

@section('content')
    <div class="container pb-5">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Pengaturan Tenggat Laporan</h1>
            <p class="text-muted mb-0">Atur tenggat laporan kemajuan dan laporan akhir kegiatan.</p>
        </div>

        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ route('admin.deadlines.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="progress_deadline" class="form-label fw-semibold">Tenggat Laporan Kemajuan</label>
                        <input type="date" id="progress_deadline" name="progress_deadline"
                            value="{{ old('progress_deadline', $deadlines->get(\App\Models\Deadline::TYPE_PROGRESS_REPORT)?->deadline_date?->format('Y-m-d')) }}"
                            min="{{ now()->toDateString() }}"
                            class="form-control @error('progress_deadline') is-invalid @enderror" required>
                        @error('progress_deadline')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="final_deadline" class="form-label fw-semibold">Tenggat Laporan Akhir</label>
                        <input type="date" id="final_deadline" name="final_deadline"
                            value="{{ old('final_deadline', $deadlines->get(\App\Models\Deadline::TYPE_FINAL_REPORT)?->deadline_date?->format('Y-m-d')) }}"
                            min="{{ old('progress_deadline', $deadlines->get(\App\Models\Deadline::TYPE_PROGRESS_REPORT)?->deadline_date?->format('Y-m-d') ?? now()->toDateString()) }}"
                            class="form-control @error('final_deadline') is-invalid @enderror" required>
                        @error('final_deadline')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="bi bi-save me-1"></i>Simpan Tenggat
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const progressDeadline = document.getElementById('progress_deadline');
            const finalDeadline = document.getElementById('final_deadline');

            if (!progressDeadline || !finalDeadline) {
                return;
            }

            const syncFinalDeadline = function () {
                if (!progressDeadline.value) {
                    finalDeadline.setCustomValidity('');
                    return;
                }

                finalDeadline.min = progressDeadline.value;

                if (finalDeadline.value && finalDeadline.value < progressDeadline.value) {
                    finalDeadline.setCustomValidity(
                        'Tenggat laporan akhir tidak boleh lebih awal dari tenggat laporan kemajuan.'
                    );
                } else {
                    finalDeadline.setCustomValidity('');
                }
            };

            progressDeadline.addEventListener('change', syncFinalDeadline);
            finalDeadline.addEventListener('input', syncFinalDeadline);
            finalDeadline.addEventListener('change', syncFinalDeadline);
            syncFinalDeadline();
        });
    </script>
@endsection
