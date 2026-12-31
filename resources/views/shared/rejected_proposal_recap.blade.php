@extends('layouts.app')

@section('title', 'Rekap Proposal Ditolak')

@section('content')
    <div class="container pb-5">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold text-primary mb-1">Rekap Proposal Ditolak</h1>
                <p class="text-muted mb-0">Daftar proposal dengan keputusan berstatus Tidak Didanai.</p>
            </div>
            <form method="GET" action="{{ route('rekap_proposal_ditolak.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                <label for="recap-year" class="form-label mb-0 text-nowrap">Tahun</label>
                <select id="recap-year" name="year" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua tahun</option>
                    @foreach ($years as $year)
                        <option value="{{ $year }}" @selected($filters['year'] === $year)>{{ $year }}</option>
                    @endforeach
                </select>
                @include('shared.partials.dosen_filter')
            </form>
        </div>

        <section class="card shadow-sm border-0" aria-label="Tabel rekap proposal ditolak">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                <h2 class="h5 fw-bold mb-0">Daftar Proposal</h2>
                <div class="text-success fw-bold">
                    Total Anggaran:
                    <span class="font-monospace">Rp {{ number_format($totalAnggaran, 0, ',', '.') }}</span>
                    <span class="small text-muted fw-normal">({{ $items->total() }} proposal tidak didanai)</span>
                </div>
            </div>

            @include('shared.partials.proposal_recap_table', ['items' => $items, 'emptyMessage' => $emptyMessage, 'showReason' => true])

            @if ($items->hasPages())
                <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <small class="text-muted">
                        Menampilkan {{ $items->firstItem() }}-{{ $items->lastItem() }} dari {{ $items->total() }} proposal
                    </small>
                    {{ $items->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </section>
    </div>
@endsection
