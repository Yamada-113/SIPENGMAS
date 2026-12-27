@extends('layouts.app')

@section('title', 'Detail Validasi Proposal - Wakil Dekan III')

@section('content')
    {{-- DEBUGGING TAG --}}

    {{-- SHARED ALERT --}}
    @include('shared.alert_script')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div class="container pb-5">
        {{-- Header &  --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Detail Validasi Proposal</h4>
                <p class="text-muted mb-0">Tinjau kelayakan proposal sebelum memberikan keputusan.</p>
            </div>
        </div>

        <div class="row">
            {{-- KOLOM KIRI (DATA PROPOSAL) --}}
            <div class="col-lg-8">

                {{-- 1. IDENTITAS USULAN --}}
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-info-circle me-2"></i>Identitas Usulan</h6>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="small text-muted fw-bold">Judul Kegiatan</label>
                                <p class="fs-5 fw-bold text-dark mb-0">{{ $detailProposal->identitas->judul ?? '-' }}</p>
                                <span class="badge {{ ($detailProposal->kategori ?? 'Pengabdian') === 'Penelitian' ? 'bg-primary' : 'bg-success' }} mt-2">
                                    {{ $detailProposal->kategori ?? 'Pengabdian' }}
                                </span>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-muted fw-bold d-block mb-1">Status Saat Ini</label>
                                <div>
                                    <span class="badge bg-{{ $detailProposal->status_color }} fs-6 px-3 py-2 rounded-pill">
                                        {{ $detailProposal->status_label }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="small text-muted fw-bold">Skema Pengabdian</label>
                                <p class="text-dark">{{ $detailProposal->skemaRef->nama ?? 'Skema Tidak ditemukan' }}</p>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-muted fw-bold">Tahun Pelaksanaan</label>
                                <p class="mb-0">{{ $detailProposal->tahun_pelaksanaan }}
                                    <span class="text-muted">({{ $detailProposal->identitas->periode_kegiatan ?? 1 }}
                                        Tahun)</span>
                                </p>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="small text-muted fw-bold">Jenis Kegiatan</label>
                            <p class="mb-0 text-dark">{{ $detailProposal->identitas->jenis_kegiatan_nama ?? '-' }}</p>
                        </div>
                        <div class="mb-0">
                            <label class="small text-muted fw-bold">Bidang Fokus</label>
                            <p class="mb-0 text-dark">{{ $detailProposal->identitas->bidang_fokus ?? '-' }}</p>
                        </div>
                    </div>
                </div>

                {{-- 2. ABSTRAK & SUBSTANSI --}}
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-file-text me-2"></i>Substansi Kegiatan</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <label class="small text-muted fw-bold mb-2">Abstrak / Ringkasan</label>
                            <div class="p-3 bg-light rounded text-secondary border"
                                style="font-style: italic; line-height: 1.6;">
                                "{{ $detailProposal->identitas->abstrak ?? '-' }}"
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="small text-muted fw-bold">Mitra Sasaran</label>
                                <p class="mb-0 fw-bold">{{ $detailProposal->atribut->nama_institusi_mitra ?? '-' }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="small text-muted fw-bold">Lokasi Kegiatan</label>
                                <p class="mb-0"><i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                    {{ $detailProposal->atribut->alamat_mitra ?? '-' }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3. RENCANA ANGGARAN --}}
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-cash-stack me-2"></i>Rencana Anggaran Biaya
                        </h6>
                        <span class="badge bg-success fs-6 font-monospace px-3 py-2">
                            Total: Rp {{ number_format($detailProposal->total_dana, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-striped mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Item Pengeluaran</th>
                                    <th class="text-end pe-4">Biaya (Rp)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="ps-4">Honor</td>
                                    <td class="text-end pe-4">
                                        {{ number_format($detailProposal->biaya->honor_output ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td class="ps-4">Biaya Inovasi</td>
                                    <td class="text-end pe-4">
                                        {{ number_format($detailProposal->biaya->belanja_non_operasional ?? 0, 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="ps-4">Perjalanan atau Transportasi</td>
                                    <td class="text-end pe-4">
                                        {{ number_format($detailProposal->biaya->transportasi ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td class="ps-4">Luaran</td>
                                    <td class="text-end pe-4">
                                        {{ number_format($detailProposal->biaya->lain_lain ?? 0, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN (PANEL VALIDASI & TIM) --}}
            <div class="col-lg-4">

                {{-- [PENTING] PANEL VALIDASI --}}
                {{-- Hanya muncul jika status == 1 (Menunggu Validasi Wadek 3) --}}
                @if ($detailProposal->status_progress == 1)
                    <div class="card shadow border-0 mb-4 bg-primary bg-opacity-10 border-primary">
                        <div class="card-body">
                            <h6 class="fw-bold text-primary mb-3"><i class="bi bi-shield-check me-2"></i>Keputusan Validasi
                            </h6>
                            <p class="small text-muted mb-3">Selesaikan pemeriksaan administrasi terlebih dahulu, lalu
                                berikan keputusan validasi untuk proposal ini.</p>

                            @if ($checklistLulus)
                                <div class="alert alert-success py-2 small mb-3" role="status">
                                    <i class="bi bi-check-circle-fill me-1"></i>Pemeriksaan administrasi <strong>Lolos</strong>.
                                    Proposal siap divalidasi.
                                </div>
                            @else
                                <div class="alert alert-warning py-2 small mb-3" role="status">
                                    Pemeriksaan administrasi belum lolos. Isi
                                    <a href="{{ route('wakil_dekan3.administrative_verification.page', $detailProposal) }}"
                                        class="alert-link fw-semibold">Checklist Pemeriksaan Administrasi</a>
                                    terlebih dahulu sebelum menyetujui proposal.
                                </div>
                            @endif

                            <div class="d-grid gap-2">
                                {{-- Tombol Terima: Trigger Modal Setuju (ID: #modalSetuju{ID}) --}}
                                <button class="btn btn-success fw-bold text-white shadow-sm" data-bs-toggle="modal"
                                    data-bs-target="#modalSetuju{{ $detailProposal->id }}"
                                    @unless ($checklistLulus)
                                        disabled title="Selesaikan pemeriksaan administrasi terlebih dahulu"
                                    @endunless>
                                    <i class="bi bi-check-circle-fill me-2"></i> Validasi / Setujui
                                </button>

                                {{-- Tombol Tolak: Trigger Modal Tolak (ID: #modalTolak{ID}) --}}
                                <button class="btn btn-danger fw-bold text-white shadow-sm" data-bs-toggle="modal"
                                    data-bs-target="#modalTolak{{ $detailProposal->id }}">
                                    <i class="bi bi-x-circle-fill me-2"></i> Tolak / Revisi
                                </button>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- TIM PELAKSANA --}}
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-people me-2"></i>Tim Pelaksana</h6>
                    </div>
                    <div class="list-group list-group-flush">
                        @foreach ($anggota as $item)
                            @php
                                $isMahasiswa =
                                    str_contains($item->peran ?? '', 'Mahasiswa') || ($item->tipe ?? '') == 'Mahasiswa';
                                $isNonDosen = ($item->tipe ?? '') === 'Non-Dosen';
                                $inisial = $isMahasiswa ? 'M' : ($isNonDosen ? 'N' : 'D');
                                $isKetua = ($item->tipe ?? '') === 'Ketua';
                                $statusApproved = $isKetua ? 1 : $item->is_approved_dosen ?? 0;
                            @endphp

                            <div class="list-group-item px-3 py-3">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0 bg-light rounded-circle d-flex align-items-center justify-content-center text-primary fw-bold"
                                        style="width: 40px; height: 40px;">
                                        {{ $inisial }}
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-0 fw-bold text-dark small">{{ $item->nama }}</h6>
                                        <small class="text-muted d-block">{{ $item->peran }}@if (! empty($item->instansi)) &middot; {{ $item->instansi }}@endif</small>
                                    </div>
                                    @if ($isKetua)
                                        <span class="badge bg-primary rounded-pill" style="font-size: 0.6rem;">Ketua</span>
                                    @elseif($isNonDosen)
                                        <span class="badge bg-info-subtle text-info rounded-pill border border-info-subtle"
                                            style="font-size: 0.6rem;">Non-Dosen</span>
                                    @elseif($statusApproved == 1 && !$isMahasiswa)
                                        <span
                                            class="badge bg-success-subtle text-success rounded-pill border border-success-subtle"
                                            style="font-size: 0.6rem;">Confirmed</span>
                                    @elseif(!$isMahasiswa)
                                        <span
                                            class="badge bg-warning-subtle text-warning rounded-pill border border-warning-subtle"
                                            style="font-size: 0.6rem;">Waiting</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @include('shared.proposal_documents', [
                    'detailProposal' => $detailProposal,
                    'lampiran' => $lampiran,
                ])

                {{-- LUARAN KEGIATAN --}}
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-archive me-2"></i>Luaran Kegiatan</h6>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-2">Daftar luaran yang telah diunggah:</p>
                        @php
                            $jmlArtikel = $lampiran->where('kategori', 'artikel')->count();
                            $jmlSertifikat = $lampiran->where('kategori', 'sertifikat')->count();
                            $jmlHKI = $lampiran->where('kategori', 'hki')->count();
                        @endphp
                        <div class="d-grid gap-2">
                            {{-- BUTTON ARTIKEL --}}
                            <button
                                class="btn btn-outline-success border text-start d-flex justify-content-between align-items-center hover-shadow"
                                data-bs-toggle="modal" data-bs-target="#modalListArtikel">
                                <span class="fw-semibold text-dark"><i class="bi bi-journal-text text-danger me-2"></i>
                                    Artikel Ilmiah</span>
                                <div class="d-flex align-items-center">
                                    @if ($jmlArtikel > 0)
                                        <span class="badge bg-success text-white rounded-pill me-2">{{ $jmlArtikel }}
                                            File</span>
                                    @endif
                                    <i class="bi bi-chevron-right text-muted"></i>
                                </div>
                            </button>
                            {{-- BUTTON SERTIFIKAT --}}
                            <button
                                class="btn btn-outline-success border text-start d-flex justify-content-between align-items-center hover-shadow"
                                data-bs-toggle="modal" data-bs-target="#modalListBuku">
                                <span class="fw-semibold text-dark"><i class="bi bi-book text-success me-2"></i>
                                    Sertifikat Seminar</span>
                                <div class="d-flex align-items-center">
                                    @if ($jmlSertifikat > 0)
                                        <span class="badge bg-success text-white rounded-pill me-2">{{ $jmlSertifikat }}
                                            File</span>
                                    @endif
                                    <i class="bi bi-chevron-right text-muted"></i>
                                </div>
                            </button>
                            {{-- BUTTON HKI --}}
                            <button
                                class="btn btn-outline-success border text-start d-flex justify-content-between align-items-center hover-shadow"
                                data-bs-toggle="modal" data-bs-target="#modalListHKI">
                                <span class="fw-semibold text-dark"><i class="bi bi-award text-warning me-2"></i>
                                    HKI</span>
                                <div class="d-flex align-items-center">
                                    @if ($jmlHKI > 0)
                                        <span class="badge bg-success text-white rounded-pill me-2">{{ $jmlHKI }}
                                            File</span>
                                    @endif
                                    <i class="bi bi-chevron-right text-muted"></i>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- DOWNLOAD PENGESAHAN --}}
                <div class="d-flex justify-content-end mt-1 mb-5">
                    @php $isReady = (int) $detailProposal->status_progress === 4 && $detailProposal->status_keputusan === 'Didanai'; @endphp
                    @can('downloadPengesahan', $detailProposal)
                        @if ($isReady)
                            <a href="{{ route('dosen.proposal.export_pdf', $detailProposal->id) }}"
                                class="btn btn-success btn-lg px-3 w-100 fw-bold shadow-sm">
                                <i class="bi bi-file-earmark-pdf-fill me-2"></i>Download Lembar Pengesahan
                            </a>
                        @endif
                    @endcan
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL LUARAN (SHARED) --}}
    @include('shared.modal_luaran', ['lampiran' => $lampiran])

    {{-- 
        MODAL ACTION (TERIMA/TOLAK/INGATKAN DEKAN) 
        Hanya dipanggil jika status proposal = 1 (Menunggu Validasi Wadek)
        Kirim variabel 'prop' (bukan proposal) agar konsisten dengan modal di halaman list.
    --}}
    @if ($detailProposal->status_progress == 1)
        @include('wakil_dekan3.partials.modal_action', [
            'prop' => $detailProposal,
            'dekanHasSignature' => $dekanHasSignature,
        ])
    @endif

@endsection

@push('styles')
    <style>
        .hover-shadow:hover {
            background-color: #f8f9fa;
            border-color: #8BC3B4 !important;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .btn-success {
            background-color: #378a75;
            border-color: #378a75;
        }

        .btn-success:hover {
            background-color: #2e7060;
            border-color: #2e7060;
        }
    </style>
@endpush

@push('scripts')
    <script>
        function showDownloadAlert() {
            Swal.fire({
                icon: 'warning',
                title: 'Belum Tersedia',
                text: 'Lembar pengesahan hanya dapat diunduh setelah proposal selesai divalidasi dan didanai.',
                confirmButtonColor: '#378a75'
            });
        }
    </script>
@endpush
