@extends('layouts.app')

@section('title', 'Detail Proposal')

@section('content')
    @php
        // Cek apakah user yang login adalah ketua pengusul
        $isPengusul = Auth::id() == $detailProposal->user_id;
        $isAnggotaDosen = $detailProposal->anggotaDosen
            ->contains(fn ($anggota) => (string) $anggota->nidn === (string) Auth::user()->nidn
                && (int) $anggota->is_approved_dosen === 1);
        $isAnggotaMahasiswa = $detailProposal->anggotaMahasiswa
            ->contains('npm', Auth::user()->username);
        $canManageProgressReports = $isPengusul || $isAnggotaDosen || $isAnggotaMahasiswa;
        $canUploadProgressReport = $canManageProgressReports
            && $detailProposal->status_progress === 4
            && $detailProposal->status_keputusan === 'Didanai'
            && $detailProposal->contract;
        $documentAttachments = $lampiran->where('kategori', 'dokumen');
        $documentCount = $documentAttachments->count();
        $remainingDocumentSlots = max(0, 3 - $documentCount);
        $canManageSupportingDocuments = $isPengusul && $detailProposal->status_keputusan === null;
        $canManageMediaLinks = $isPengusul
            && $detailProposal->kategori === 'Pengabdian'
            && $detailProposal->status_keputusan === 'Didanai';
        $mediaLinkValues = old('links');
        if (! is_array($mediaLinkValues)) {
            $mediaLinkValues = $detailProposal->mediaLinks
                ->pluck('url')
                ->all();
        }
        if (count($mediaLinkValues) === 0) {
            $mediaLinkValues = [''];
        }
    @endphp

    {{-- Alert Script & SweetAlert --}}
    @include('shared.alert_script')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

   

    <div class="container pb-5 detail-proposal">
        <div class="mb-4">
            <h4 class="fw-bold mb-1">Detail Proposal</h4>
            <p class="text-muted mb-0">Semua informasi proposal dalam satu halaman.</p>
        </div>

        <div class="row">
            {{-- KOLOM KIRI --}}
            <div class="col-lg-8">

                {{-- 1. IDENTITAS USULAN --}}
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-info-circle me-2"></i>Identitas Usulan</h6>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-12 mb-2">
                                <span class="badge {{ ($detailProposal->kategori ?? 'Pengabdian') === 'Penelitian' ? 'bg-primary' : 'bg-success' }}">
                                    {{ $detailProposal->kategori ?? 'Pengabdian' }}
                                </span>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-muted fw-bold">Judul Kegiatan</label>
                                <p class="fs-5 fw-bold text-dark mb-0">{{ $detailProposal->identitas->judul ?? '-' }}</p>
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
                                <p class="mb-0 fw-semibold text-primary">
                                    {{ $detailProposal->skemaRef->nama ?? 'Skema Tidak Ditemukan' }}
                                </p>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-muted fw-bold">Jenis Kegiatan</label>
                                <p class="mb-0">{{ $detailProposal->identitas->jenis_kegiatan_nama ?? '-' }}</p>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="small text-muted fw-bold">Tahun Pelaksanaan</label>
                                <p class="mb-0">{{ $detailProposal->tahun_pelaksanaan }}
                                    <span class="text-muted">({{ $detailProposal->identitas->periode_kegiatan ?? 1 }} Tahun)</span>
                                </p>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="small text-muted fw-bold">Bidang Fokus</label>
                            <p class="mb-0 text-dark">{{ $detailProposal->identitas->bidang_fokus ?? '-' }}</p>
                        </div>
                    </div>
                </div>
                @if ($detailProposal->status_keputusan)
                    @php
                        $didanai = $detailProposal->status_keputusan === 'Didanai';
                    @endphp
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="fw-bold text-primary mb-0"><i class="bi bi-clock-history me-2"></i>Pelacakan Keputusan dan Pengesahan</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-flex gap-3 mb-3">
                                <i class="bi bi-check-circle-fill text-success"></i>
                                <div><div class="fw-semibold small">Usulan diajukan</div><small class="text-muted">Proposal diterima untuk diperiksa.</small></div>
                            </div>
                            <div class="d-flex gap-3 mb-3">
                                <i class="bi bi-check-circle-fill text-success"></i>
                                <div><div class="fw-semibold small">Verifikasi administrasi</div><small class="text-muted">Pemeriksaan kelengkapan administrasi selesai.</small></div>
                            </div>
                            <div class="d-flex gap-3 mb-3">
                                <i class="bi {{ $didanai ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }}"></i>
                                <div class="min-w-0">
                                    <div class="fw-semibold small">Keputusan pendanaan</div>
                                    <small class="text-muted d-block">Proposal ditetapkan sebagai {{ $detailProposal->status_keputusan }}.</small>
                                    <small class="text-muted d-block">{{ $detailProposal->keputusan_pada?->format('d-m-Y H:i') ?? 'Waktu keputusan belum tercatat' }}</small>
                                    @if ($detailProposal->catatan_keputusan)
                                        <small class="d-block"><span class="fw-semibold">Catatan Penetapan:</span> {{ $detailProposal->catatan_keputusan }}</small>
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex gap-3">
                                <i class="bi {{ $didanai && $detailProposal->pengesahan ? 'bi-check-circle-fill text-success' : 'bi-dash-circle text-secondary' }}"></i>
                                <div class="min-w-0">
                                    <div class="fw-semibold small">Pengesahan proposal</div>
                                                @if ($detailProposal->status_keputusan === 'Didanai' && $detailProposal->pengesahan?->status_pengesahan === 'menunggu_pengesahan')
                                                    <div class="fw-semibold">
                                                        Status Pengesahan: Dialihkan ke antrean pengesahan {{ $detailProposal->pengesahan->pengesah_role }}
                                                    </div>
                                                    <p class="small text-muted mb-1">
                                                        Jalur {{ $detailProposal->pengesahan->jalur_pengesahan }}
                                                        @if ($detailProposal->pengesahan->dialihkan_pada)
                                                            - {{ $detailProposal->pengesahan->dialihkan_pada->format('d-m-Y H:i') }}
                                                        @endif
                                                    </p>
                                                    <div class="small">
                                                        <span class="fw-semibold">Penanda tangan lembar pengesahan:</span>
                                                        @if ($penandaTangan)
                                                            {{ $penandaTangan->role }}
                                                            {{ $penandaTangan->name }}
                                                            @if ($penandaTangan->nidn)
                                                                <span class="text-muted">(NIP {{ $penandaTangan->nidn }})</span>
                                                            @endif
                                                        @else
                                                            <span class="text-muted">Belum ada akun Wakil Dekan aktif untuk jalur ini.</span>
                                                        @endif
                                                    </div>
                                                @elseif ($detailProposal->status_keputusan === 'Tidak Didanai')
                                                    <div class="fw-semibold">Status Pengesahan: Tidak masuk antrean pengesahan Wakil Dekan 3</div>
                                                    <small class="text-muted">Proposal berstatus Tidak Didanai.</small>
                                                @else
                                                    <div class="fw-semibold">Pengalihan pengesahan belum tercatat</div>
                                                    <small class="text-muted">Informasi pengesahan belum tersedia.</small>
                                                @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 2. ABSTRAK & MITRA --}}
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

                {{-- 3. RENCANA ANGGARAN (RAB) --}}
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-cash-stack me-2"></i>Rencana Anggaran Biaya</h6>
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
                                <!-- <tr>
                                    <td class="ps-4">Bahan Pelatihan</td>
                                    <td class="text-end pe-4">
                                        {{ number_format($detailProposal->biaya->bahan_habis_pakai ?? 0, 0, ',', '.') }}
                                    </td>
                                </tr> -->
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
                {{-- Hasil evaluasi dibatasi pada pemilik, penanggung jawab aktif, dan Admin. --}}
                @isset($ringkasanEvaluasi)
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="fw-bold text-primary mb-0"><i class="bi bi-list-check me-2"></i>Hasil Evaluasi</h6>
                        </div>
                        <div class="card-body">
                            @if ($ringkasanEvaluasi['sudah_dievaluasi'])
                                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                                    <span class="fw-bold">{{ $ringkasanEvaluasi['sesuai'] }} dari {{ $ringkasanEvaluasi['total'] }} butir terpenuhi</span>
                                    <span class="fw-bold text-primary">{{ $ringkasanEvaluasi['persentase'] }}%</span>
                                </div>
                                <div class="progress mb-3" role="progressbar"
                                    aria-label="Persentase pemenuhan checklist evaluasi"
                                    aria-valuenow="{{ $ringkasanEvaluasi['persentase'] }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar bg-success"
                                        style="width: {{ $ringkasanEvaluasi['persentase'] }}%">
                                        {{ $ringkasanEvaluasi['persentase'] }}%
                                    </div>
                                </div>
                                @if ($ringkasanEvaluasi['sesuai'] < $ringkasanEvaluasi['total'])
                                    <div class="mb-3">
                                        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">
                                            Perlu tindak lanjut: {{ $ringkasanEvaluasi['tidak_sesuai'] }} butir
                                        </span>
                                    </div>
                                @endif
                                <div class="border rounded bg-light p-2 small">
                                    <div class="fw-semibold">Ringkasan hasil evaluasi</div>
                                    {{ $ringkasanEvaluasi['catatan'] ?: 'Tidak ada catatan evaluator.' }}
                                </div>
                            @else
                                <div class="text-muted fw-semibold">Belum dievaluasi</div>
                                <div class="progress mt-2" role="progressbar"
                                    aria-label="Persentase pemenuhan checklist evaluasi"
                                    aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar" style="width: 0%">0%</div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endisset

                {{-- 3. LAPORAN KEMAJUAN KEGIATAN --}}
                @if ($canManageProgressReports)
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="fw-bold text-primary mb-0">
                                <i class="bi bi-file-earmark-bar-graph me-2"></i>Laporan Kemajuan
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="small text-muted mb-3">
                                <div>
                                    Tenggat laporan kemajuan:
                                    <strong>{{ $progressReportDeadline?->translatedFormat('d M Y') ?? 'Belum diatur Admin' }}</strong>
                                </div>
                                <div>
                                    Tenggat laporan akhir:
                                    <strong>{{ $finalReportDeadline?->translatedFormat('d M Y') ?? 'Belum diatur Admin' }}</strong>
                                </div>
                            </div>
                            @forelse ($detailProposal->progressReports as $report)
                                <div class="d-flex justify-content-between align-items-center gap-2 border rounded p-2 mb-2">
                                    <div class="text-break">
                                        <div class="fw-semibold small">{{ $report->original_name }}</div>
                                        <small class="text-muted">
                                            {{ number_format($report->file_size / 1048576, 2, ',', '.') }} MB |
                                            {{ $report->created_at->format('d-m-Y H:i') }}
                                        </small>
                                    </div>
                                    <a href="{{ route('dosen.proposal.progress_reports.download', [$detailProposal, $report]) }}"
                                        class="btn btn-sm btn-outline-primary flex-shrink-0">
                                        <i class="bi bi-download me-1"></i>Unduh
                                    </a>
                                </div>
                            @empty
                                <p class="text-muted small mb-3">Belum ada laporan kemajuan.</p>
                            @endforelse

                            @if ($canUploadProgressReport)
                                <form action="{{ route('dosen.proposal.progress_reports.store', $detailProposal) }}"
                                    method="POST" enctype="multipart/form-data" class="mt-3">
                                    @csrf
                                    <label for="file_laporan" class="form-label fw-semibold">Unggah Laporan Kemajuan PDF</label>
                                    <input type="file" id="file_laporan" name="file_laporan"
                                        class="form-control @error('file_laporan') is-invalid @enderror"
                                        accept="application/pdf,.pdf" required>
                                    @error('file_laporan')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">PDF, maksimal 10 MB.</div>
                                    <button type="submit" class="btn btn-primary fw-bold w-100 mt-3">
                                        <i class="bi bi-upload me-1"></i>Unggah Laporan
                                    </button>
                                </form>
                            @elseif ($detailProposal->status_keputusan !== 'Didanai')
                                <div class="alert alert-secondary small mb-0">Laporan kemajuan hanya tersedia untuk kegiatan yang sudah Didanai.</div>
                            @elseif (! $detailProposal->contract)
                                <div class="alert alert-warning small mb-0">Dokumen kontrak belum tersedia. Unggah kontrak melalui Admin LPPM terlebih dahulu.</div>
                            @endif
                        </div>
                    </div>
                @endif

                @include('dosen.partials.luaran_jurnal')
                @include('dosen.partials.luaran_manuskrip')
                @include('dosen.partials.luaran_paten')

                {{-- 4. LUARAN KEGIATAN --}}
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

                        <div class="d-flex flex-column gap-2">
                            
                            {{-- ITEM 1: ARTIKEL ILMIAH --}}
                            <div class="d-flex gap-2">
                                <button class="btn btn-outline-success border text-start d-flex justify-content-between align-items-center hover-shadow flex-grow-1"
                                    data-bs-toggle="modal" data-bs-target="#modalListArtikel">
                                    <span class="fw-semibold text-dark"><i class="bi bi-journal-text text-danger me-2"></i> Artikel Ilmiah</span>
                                    <div class="d-flex align-items-center">
                                        @if ($jmlArtikel > 0)
                                            <span class="badge bg-success text-white rounded-pill me-2">{{ $jmlArtikel }}</span>
                                        @endif
                                        <i class="bi bi-chevron-right text-muted"></i>
                                    </div>
                                </button>
                                {{-- Tombol Upload Khusus Pengusul --}}
                                @if($isPengusul)
                                    <button class="btn btn-success text-white" data-bs-toggle="modal" data-bs-target="#modalUploadArtikel" title="Upload Artikel">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                @endif
                            </div>

                            {{-- ITEM 2: SERTIFIKAT --}}
                            <div class="d-flex gap-2">
                                <button class="btn btn-outline-success border text-start d-flex justify-content-between align-items-center hover-shadow flex-grow-1"
                                    data-bs-toggle="modal" data-bs-target="#modalListBuku">
                                    <span class="fw-semibold text-dark"><i class="bi bi-book text-success me-2"></i> Sertifikat Seminar</span>
                                    <div class="d-flex align-items-center">
                                        @if ($jmlSertifikat > 0)
                                            <span class="badge bg-success text-white rounded-pill me-2">{{ $jmlSertifikat }}</span>
                                        @endif
                                        <i class="bi bi-chevron-right text-muted"></i>
                                    </div>
                                </button>
                                @if($isPengusul)
                                    <button class="btn btn-success text-white" data-bs-toggle="modal" data-bs-target="#modalUploadSertifikat" title="Upload Sertifikat">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                @endif
                            </div>

                            {{-- ITEM 3: HKI --}}
                            <div class="d-flex gap-2">
                                <button class="btn btn-outline-success border text-start d-flex justify-content-between align-items-center hover-shadow flex-grow-1"
                                    data-bs-toggle="modal" data-bs-target="#modalListHKI">
                                    <span class="fw-semibold text-dark"><i class="bi bi-award text-warning me-2"></i> HKI</span>
                                    <div class="d-flex align-items-center">
                                        @if ($jmlHKI > 0)
                                            <span class="badge bg-success text-white rounded-pill me-2">{{ $jmlHKI }}</span>
                                        @endif
                                        <i class="bi bi-chevron-right text-muted"></i>
                                    </div>
                                </button>
                                @if($isPengusul)
                                    <button class="btn btn-success text-white" data-bs-toggle="modal" data-bs-target="#modalUploadHKI" title="Upload HKI">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                @endif
                            </div>

                        </div>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN --}}
            <div class="col-lg-4">

                {{-- PANEL KEPUTUSAN (INVITATION) --}}
                @if (isset($statusUndanganSaya) && $statusUndanganSaya === 0 && isset($idUndanganSaya))
                    <div class="card shadow border-0 mb-4 bg-primary bg-opacity-10 border-primary">
                        <div class="card-body">
                            <h6 class="fw-bold text-primary mb-3"><i class="bi bi-shield-check me-2"></i>Keputusan Bergabung</h6>
                            <p class="small text-muted mb-3">Anda diundang dalam proposal ini. Tentukan pilihan:</p>

                            <div class="d-grid gap-2">
                                <button class="btn btn-success fw-bold text-white shadow-sm" data-bs-toggle="modal"
                                    data-bs-target="#modalTerimaAnggota">
                                    <i class="bi bi-check-circle-fill me-2"></i> Terima
                                </button>
                                <button class="btn btn-danger fw-bold text-white shadow-sm" data-bs-toggle="modal"
                                    data-bs-target="#modalTolakAnggota">
                                    <i class="bi bi-x-circle-fill me-2"></i> Tolak
                                </button>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 1. TIM PELAKSANA --}}
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-people me-2"></i>Tim Pelaksana</h6>
                    </div>
                    <div class="list-group list-group-flush">
                        @foreach ($anggota as $item)
                            @php
                                $isMahasiswa = str_contains($item->peran ?? '', 'Mahasiswa') || ($item->tipe ?? '') == 'Mahasiswa';
                                $inisial = $isMahasiswa ? 'M' : 'D';
                                $isKetua = ($item->tipe ?? '') === 'Ketua';
                                $statusApproved = $isKetua ? 1 : $item->is_approved_dosen ?? 0;
                            @endphp

                            <div class="list-group-item px-3 py-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-shrink-0 bg-light rounded-circle d-flex align-items-center justify-content-center text-primary fw-bold"
                                            style="width: 40px; height: 40px;">
                                            {{ $inisial }}
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.95rem;">
                                                {{ $item->nama }}</h6>
                                            <small class="text-muted">{{ $item->peran }}</small>
                                        </div>
                                    </div>

                                    @if (!$isMahasiswa)
                                        <div class="ms-2">
                                            @if ($statusApproved == 1)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                                                    <i class="bi bi-check-circle-fill me-1"></i>
                                                    {{ $isKetua ? 'Pengusul' : 'Setuju' }}
                                                </span>
                                            @else
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill">
                                                    <i class="bi bi-clock-history me-1"></i> Menunggu
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 2. BERKAS --}}
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-folder me-2"></i>Berkas</h6>
                    </div>
                    <div class="card-body">
                        <div class="text-primary fw-semibold small mb-2"><i class="bi bi-file-earmark-text me-1"></i>Dokumen Proposal</div>
                        <div class="d-grid">
                            <a href="{{ route('proposal.file.show', $detailProposal) }}"
                                class="btn btn-outline-primary fw-bold py-2 border-2">
                                <i class="bi bi-download me-2"></i> Unduh File Proposal
                            </a>
                        </div>
                        <div class="mt-2 text-center">
                            <div class="small fw-semibold text-break">
                                {{ $detailProposal->file_proposal_original_name ?: 'Berkas proposal' }}
                            </div>
                            @if ($detailProposal->file_proposal_size)
                                <small class="text-muted">
                                    {{ number_format($detailProposal->file_proposal_size / 1048576, 2, ',', '.') }} MB
                                    ({{ number_format($detailProposal->file_proposal_size, 0, ',', '.') }} byte)
                                </small>
                            @endif
                        </div>
                    </div>
                    <div class="card-body border-top">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-paperclip me-2"></i>Dokumen Lampiran</h6>
                        <span id="supporting-document-count" class="badge bg-secondary">{{ $documentCount }}/3 berkas</span>
                        @if ($canManageSupportingDocuments)
                            @if ($remainingDocumentSlots > 0)
                                <button class="btn btn-sm btn-outline-primary fw-bold" data-bs-toggle="modal"
                                    data-bs-target="#modaldokumen">
                                    <i class="bi bi-upload me-2"></i> Upload
                                </button>
                            @else
                                <span class="badge bg-warning text-dark">Batas maksimal tercapai</span>
                            @endif
                        @endif
                    </div>
                        @forelse($documentAttachments as $item)
                            <div class="d-grid gap-2 mb-2">
                                <a href="{{ route('proposal.attachment.show', [$item->proposal_id, $item->id]) }}"
                                    class="btn btn-light btn-sm text-dark text-start text-break border-0">
                                    <i class="bi bi-download me-2 text-primary"></i> Unduh {{ $item->judul }}
                                </a>
                                @if ($canManageSupportingDocuments)
                                    <form action="{{ route('dosen.proposal.documents.destroy', [$detailProposal, $item]) }}"
                                        method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <div class="text-center py-4 bg-light rounded border border-dashed">
                                <p class="text-muted small mb-0">Belum ada Dokumen.</p>
                            </div>
                        @endforelse
                    </div>
                    @can('viewContract', $detailProposal)
                        <div class="card-body border-top">
                            <div class="text-primary fw-semibold small mb-2"><i class="bi bi-file-earmark-check me-1"></i>Dokumen Kontrak</div>
                            @if ($detailProposal->contract)
                                <a href="{{ route('proposal.contract.show', $detailProposal) }}" class="btn btn-outline-primary fw-bold w-100" download>
                                    <i class="bi bi-download me-2"></i>Unduh Kontrak
                                </a>
                                <div class="mt-2 text-center">
                                    <div class="small text-muted">Nama Berkas</div>
                                    <div class="small fw-semibold text-break">{{ $detailProposal->contract->original_name ?: 'kontrak.pdf' }}</div>
                                    <small class="text-muted d-block">
                                        <span class="d-block">Nomor Kontrak: {{ $detailProposal->contract->contract_number }}</span>
                                        <span class="d-block">Tanggal Kontrak: {{ $detailProposal->contract->contract_date?->translatedFormat('d M Y') ?? '-' }}</span>
                                        <span class="d-block">Tanggal Unggah: {{ $detailProposal->contract->created_at?->translatedFormat('d M Y, H:i') ?? '-' }}</span>
                                    </small>
                                </div>
                            @else
                                <div class="alert alert-secondary small mb-0">Dokumen kontrak belum tersedia.</div>
                            @endif
                        </div>
                    @endcan
                </div>

                @include('dosen.partials.surat_tugas')

                @if ($detailProposal->kategori === 'Pengabdian')
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="fw-bold text-primary mb-0"><i class="bi bi-images me-2"></i>Bukti Kegiatan</h6>
                        </div>
                        <div class="bukti-kegiatan">
                            @include('dosen.partials.dokumentasi_kegiatan')
                            @include('dosen.partials.video_kegiatan')
                {{-- PUBLIKASI MEDIA MASSA --}}
                                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="fw-bold text-primary mb-0">
                                <i class="bi bi-newspaper me-2"></i>Publikasi Media Massa
                            </h6>
                        </div>
                        <div class="card-body">
                            @if ($canManageMediaLinks)
                                <form action="{{ route('dosen.proposal.media_links.update', $detailProposal) }}" method="POST">
                                    @csrf
                                    @method('PUT')

                                    <label class="form-label fw-semibold">
                                        Tautan Publikasi Media Massa <span class="text-danger">*</span>
                                    </label>
                                    <div id="media-link-list" class="d-flex flex-column gap-2">
                                        @foreach ($mediaLinkValues as $index => $mediaLink)
                                            <div class="input-group media-link-input">
                                                <input type="url"
                                                    class="form-control @error('links.' . $index) is-invalid @enderror"
                                                    name="links[]"
                                                    value="{{ $mediaLink }}"
                                                    placeholder="https://..."
                                                    pattern="https:\/\/.+"
                                                    title="Masukkan URL https yang valid"
                                                    {{ $index === 0 ? 'required' : '' }}>
                                                @if ($index > 0)
                                                    <button type="button" class="btn btn-outline-danger remove-media-link"
                                                        title="Hapus tautan">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                @endif
                                                @error('links.' . $index)
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="form-text mb-2">
                                        Minimal 1 tautan dan maksimal 5 tautan. Tautan harus diawali <strong>https://</strong>.
                                    </div>

                                    @error('links')
                                        <div class="alert alert-danger py-2 small">{{ $message }}</div>
                                    @enderror

                                    <button type="button" id="add-media-link"
                                        class="btn btn-outline-primary btn-sm mb-3"
                                        @if (count($mediaLinkValues) >= 5) disabled @endif>
                                        <i class="bi bi-plus-lg me-1"></i>Tambah Tautan
                                    </button>
                                    <button type="submit" class="btn btn-primary fw-bold w-100">
                                        <i class="bi bi-save me-1"></i>Simpan Publikasi
                                    </button>
                                </form>

                                @if ($detailProposal->mediaLinks->isNotEmpty())
                                    <div class="mt-3">
                                        <div class="fw-semibold small mb-2">Tautan tersimpan:</div>
                                        @foreach ($detailProposal->mediaLinks as $mediaLink)
                                            <a href="{{ $mediaLink->url }}" target="_blank" rel="noopener noreferrer"
                                                class="d-flex align-items-center justify-content-between gap-2 btn btn-light btn-sm text-start text-break border mb-2">
                                                <span class="text-primary text-break">{{ $mediaLink->url }}</span>
                                                <i class="bi bi-box-arrow-up-right flex-shrink-0"></i>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            @else
                                @forelse ($detailProposal->mediaLinks as $mediaLink)
                                    <a href="{{ $mediaLink->url }}" target="_blank" rel="noopener noreferrer"
                                        class="d-flex align-items-center justify-content-between gap-2 btn btn-light btn-sm text-start text-break border mb-2">
                                        <span class="text-primary text-break">{{ $mediaLink->url }}</span>
                                        <i class="bi bi-box-arrow-up-right flex-shrink-0"></i>
                                    </a>
                                @empty
                                    <div class="alert alert-secondary small mb-0">
                                        Belum ada tautan publikasi media massa.
                                    </div>
                                @endforelse
                            @endif
                        </div>
                    </div>
                        </div>
                    </div>
                @endif

                @include('dosen.partials.pratinjau_pengesahan')
            </div>
        </div>
    </div>

    @if ($canManageMediaLinks)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const list = document.getElementById('media-link-list');
                const addButton = document.getElementById('add-media-link');
                if (!list || !addButton) return;

                const updateAddButton = () => {
                    addButton.disabled = list.querySelectorAll('.media-link-input').length >= 5;
                };

                addButton.addEventListener('click', function () {
                    const count = list.querySelectorAll('.media-link-input').length;
                    if (count >= 5) return;

                    const wrapper = document.createElement('div');
                    wrapper.className = 'input-group media-link-input';
                    wrapper.innerHTML = `
                        <input type="url" class="form-control" name="links[]"
                            placeholder="https://..." pattern="https:\\/\\/.+" 
                            title="Masukkan URL https yang valid">
                        <button type="button" class="btn btn-outline-danger remove-media-link" title="Hapus tautan">
                            <i class="bi bi-trash"></i>
                        </button>
                    `;
                    list.appendChild(wrapper);
                    wrapper.querySelector('input').focus();
                    updateAddButton();
                });

                list.addEventListener('click', function (event) {
                    const removeButton = event.target.closest('.remove-media-link');
                    if (!removeButton) return;
                    removeButton.closest('.media-link-input').remove();
                    updateAddButton();
                });
            });
        </script>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL SECTION --}}
    {{-- ========================================================== --}}

    {{-- MODAL LIST LUARAN (SHARED) --}}
    @include('shared.modal_luaran', ['lampiran' => $lampiran])

    {{-- MODAL UNDANGAN (TERIMA/TOLAK) --}}
    @if (isset($idUndanganSaya) && $statusUndanganSaya === 0)
        <div class="modal fade" id="modalTerimaAnggota" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title fw-bold">Konfirmasi Bergabung</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="{{ route('dosen.anggota.terima', $idUndanganSaya) }}" method="POST">
                        @csrf
                        <div class="modal-body text-center p-4">
                            <div class="mb-3 text-success"><i class="bi bi-check-circle" style="font-size: 3rem;"></i></div>
                            <h6 class="fw-bold">Anda bersedia bergabung dalam proposal ini?</h6>
                        </div>
                        <div class="modal-footer justify-content-center">
                            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-success fw-bold px-4">Ya, Saya Bersedia</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalTolakAnggota" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title fw-bold">Tolak Undangan</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="{{ route('dosen.anggota.tolak', $idUndanganSaya) }}" method="POST">
                        @csrf
                        <div class="modal-body p-4 text-center">
                            <div class="mb-3 text-danger"><i class="bi bi-x-circle" style="font-size: 3rem;"></i></div>
                            <h6 class="fw-bold">Anda yakin menolak undangan ini?</h6>
                        </div>
                        <div class="modal-footer justify-content-center">
                            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger fw-bold px-4">Ya, Tolak</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL UPLOAD DOKUMEN --}}
    @if ($canManageSupportingDocuments && $remainingDocumentSlots > 0)
        <div class="modal fade" id="modaldokumen" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Unggah Dokumen Pendukung</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <form id="supporting-document-upload-form"
                        action="{{ route('dosen.proposal.documents.store', $detailProposal) }}" method="POST"
                        enctype="multipart/form-data" data-uploaded-count="{{ $documentCount }}" data-max-documents="3">
                        @csrf
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="supporting-document-files" class="form-label fw-bold">Berkas PDF</label>
                                <input class="form-control" type="file" id="supporting-document-files"
                                    name="supporting_documents[]" accept="application/pdf,.pdf" multiple required
                                    aria-describedby="supporting-document-help supporting-document-preview supporting-document-error">
                                <div id="supporting-document-help" class="form-text">
                                    Pilih maksimal {{ $remainingDocumentSlots }} berkas lagi. Setiap berkas PDF maksimal 5 MB.
                                    Total maksimal 3 berkas per proposal.
                                </div>
                            </div>
                            <div id="supporting-document-preview" class="list-group mb-3 d-none"
                                aria-live="polite"></div>
                            <div id="supporting-document-error" class="alert alert-danger py-2 d-none"
                                role="alert"></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" id="supporting-document-submit" class="btn btn-success text-white">
                                <span id="supporting-document-submit-label">Unggah Dokumen</span>
                                <span id="supporting-document-submit-loader" class="d-none">
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                    Mengunggah...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL UPLOAD ARTIKEL --}}
    <div class="modal fade" id="modalUploadArtikel" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Unggah Artikel Ilmiah</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('dosen.lampiran.store', $detailProposal->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="kategori" value="artikel">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Judul Artikel</label>
                            <input type="text" class="form-control" name="judul" required placeholder="Contoh: Publikasi Jurnal X...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">File (PDF)</label>
                            <input class="form-control" type="file" name="file_upload" accept=".pdf" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL UPLOAD SERTIFIKAT --}}
    <div class="modal fade" id="modalUploadSertifikat" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Unggah Sertifikat Seminar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('dosen.lampiran.store', $detailProposal->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="kategori" value="sertifikat">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Kegiatan / Seminar</label>
                            <input type="text" class="form-control" name="judul" required placeholder="Contoh: Seminar Nasional TI...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">File (PDF/JPG)</label>
                            <input class="form-control" type="file" name="file_upload" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL UPLOAD HKI --}}
    <div class="modal fade" id="modalUploadHKI" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Unggah Bukti HKI</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('dosen.lampiran.store', $detailProposal->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="kategori" value="hki">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Judul HKI</label>
                            <input type="text" class="form-control" name="judul" required placeholder="Contoh: Hak Cipta Aplikasi...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">File (PDF)</label>
                            <input class="form-control" type="file" name="file_upload" accept=".pdf" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        function showDownloadAlert() {
            Swal.fire({
                icon: 'warning',
                title: 'Belum Tersedia',
                text: 'Maaf, lembar pengesahan baru dapat diunduh setelah proposal divalidasi dan disetujui oleh Wakil Rektor 3.',
                confirmButtonColor: '#378a75',
                confirmButtonText: 'Mengerti'
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            const uploadForm = document.getElementById('supporting-document-upload-form');
            if (!uploadForm) return;

            const fileInput = document.getElementById('supporting-document-files');
            const preview = document.getElementById('supporting-document-preview');
            const errorContainer = document.getElementById('supporting-document-error');
            const submitButton = document.getElementById('supporting-document-submit');
            const submitLabel = document.getElementById('supporting-document-submit-label');
            const submitLoader = document.getElementById('supporting-document-submit-loader');
            const uploadedCount = Number(uploadForm.dataset.uploadedCount);
            const maximumDocuments = Number(uploadForm.dataset.maxDocuments);
            const maximumFileSize = 5 * 1024 * 1024;
            let isUploading = false;

            const formatFileSize = (size) => {
                if (size >= 1024 * 1024) {
                    return `${(size / (1024 * 1024)).toLocaleString('id-ID', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                    })} MB`;
                }

                return `${(size / 1024).toLocaleString('id-ID', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                })} KB`;
            };

            const validateFile = (file) => {
                if (!file.name.toLowerCase().endsWith('.pdf')) {
                    return 'Format dokumen pendukung harus PDF.';
                }
                if (file.size > maximumFileSize) {
                    return 'Ukuran dokumen pendukung maksimal 5 MB.';
                }

                return '';
            };

            const renderSelectedFiles = () => {
                const files = Array.from(fileInput.files);
                preview.replaceChildren();
                preview.classList.toggle('d-none', files.length === 0);

                files.forEach((file) => {
                    const item = document.createElement('div');
                    item.className = 'list-group-item d-flex justify-content-between align-items-start gap-3';
                    const name = document.createElement('span');
                    name.className = 'text-break';
                    name.textContent = file.name;
                    const size = document.createElement('small');
                    size.className = 'text-muted text-nowrap';
                    size.textContent = formatFileSize(file.size);
                    item.append(name, size);
                    preview.appendChild(item);
                });

                let errorMessage = '';
                if (files.length === 0) {
                    errorMessage = 'Pilih minimal satu dokumen pendukung.';
                } else if (files.length > maximumDocuments - uploadedCount) {
                    errorMessage = `Maksimal 3 dokumen pendukung dapat diunggah pada satu proposal. Sisa kuota ${maximumDocuments - uploadedCount} berkas.`;
                } else {
                    const invalidFile = files.find((file) => validateFile(file));
                    if (invalidFile) errorMessage = `${invalidFile.name}: ${validateFile(invalidFile)}`;
                }

                errorContainer.textContent = errorMessage;
                errorContainer.classList.toggle('d-none', !errorMessage);
                fileInput.classList.toggle('is-invalid', Boolean(errorMessage));

                return { files, errorMessage };
            };

            fileInput.addEventListener('change', renderSelectedFiles);

            uploadForm.addEventListener('submit', async function (event) {
                event.preventDefault();
                if (isUploading) return;

                const { files, errorMessage } = renderSelectedFiles();
                if (errorMessage) {
                    fileInput.focus();
                    return;
                }

                isUploading = true;
                submitButton.disabled = true;
                submitLabel.classList.add('d-none');
                submitLoader.classList.remove('d-none');

                let uploadedFiles = 0;
                let uploadError = '';
                for (const file of files) {
                    const requestData = new FormData();
                    requestData.append('_token', uploadForm.querySelector('input[name="_token"]').value);
                    requestData.append('file_document', file, file.name);

                    let response;
                    try {
                        response = await fetch(uploadForm.action, {
                            method: 'POST',
                            body: requestData,
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            credentials: 'same-origin',
                        });
                    } catch (error) {
                        uploadError = 'Gagal menghubungi server. Periksa koneksi lalu coba lagi.';
                        break;
                    }

                    let payload;
                    try {
                        payload = await response.json();
                    } catch (error) {
                        uploadError = `Server mengembalikan respons tidak valid (HTTP ${response.status}).`;
                        break;
                    }

                    if (!response.ok || !payload.success) {
                        const validationMessages = Object.values(payload.errors || {}).flat();
                        uploadError = validationMessages[0] || payload.message || `Gagal mengunggah dokumen (HTTP ${response.status}).`;
                        break;
                    }

                    uploadedFiles++;
                }

                if (uploadedFiles === files.length) {
                    window.location.reload();
                    return;
                }

                if (uploadedFiles > 0) {
                    errorContainer.textContent = `${uploadedFiles} dokumen berhasil diunggah sebelum terjadi kesalahan: ${uploadError} Halaman akan dimuat ulang.`;
                    errorContainer.classList.remove('d-none');
                    window.setTimeout(() => window.location.reload(), 2500);
                    return;
                }

                errorContainer.textContent = uploadError;
                errorContainer.classList.remove('d-none');
                isUploading = false;
                submitButton.disabled = false;
                submitLabel.classList.remove('d-none');
                submitLoader.classList.add('d-none');
            });
        });
    </script>
@endpush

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

        .bg-success-subtle {
            background-color: #d1e7dd !important;
        }

        .detail-proposal .min-w-0, .detail-proposal .list-group-item .flex-grow-1 { min-width: 0; overflow-wrap: anywhere; }
        .detail-proposal .card-body { overflow-wrap: anywhere; }

        .detail-proposal .bukti-kegiatan > .card { box-shadow: none !important; margin-bottom: 0 !important; border-radius: 0; }
        .detail-proposal .bukti-kegiatan > .card + script + .card,
        .detail-proposal .bukti-kegiatan > .card ~ .card { border-top: 1px solid #dee2e6 !important; }
    </style>
@endpush