@extends('layouts.app')

@section('title', 'Detail Proposal (Admin)')

@section('content')
    @include('shared.alert_script')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div class="container pb-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Detail Rekapitulasi Proposal</h4>
                <p class="text-muted mb-0">Tinjau proposal dan dokumen yang terlampir.</p>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">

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
                                {{ $detailProposal->skemaRef->nama ?? 'Skema Tidak Ditemukan' }}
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
                                    <span class="text-muted">({{ $detailProposal->identitas->periode_kegiatan ?? 1 }}
                                        Tahun)</span>
                                </p>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="small text-muted fw-bold">Bidang Fokus</label>
                            <p class="mb-0 text-dark">{{ $detailProposal->identitas->bidang_fokus ?? '-' }}</p>
                        </div>
                    </div>
                </div>

                <section class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold text-primary mb-0">
                            <i class="bi bi-award me-2"></i>Penetapan Status Seleksi
                        </h6>
                    </div>
                    <div class="card-body">
                        @if ($detailProposal->status_keputusan)
                            <div class="mb-3">
                                <span class="badge bg-{{ $detailProposal->status_color }} fs-6 px-3 py-2 rounded-pill">
                                    {{ $detailProposal->status_keputusan }}
                                </span>
                            </div>
                            @if ($detailProposal->dana_disetujui !== null)
                                <div class="mb-3">
                                    <label class="small text-muted fw-bold">Dana Disetujui</label>
                                    <p class="mb-0 fw-semibold text-success">
                                        Rp {{ number_format((float) $detailProposal->dana_disetujui, 0, ',', '.') }}
                                    </p>
                                </div>
                            @endif
                            <label class="small text-muted fw-bold">Masukan Reviewer</label>
                            <p class="mb-0">{{ $detailProposal->masukan_reviewer ?? $detailProposal->catatan_keputusan ?? '-' }}</p>
                        @elseif ($detailProposal->verificationChecklist?->hasil === 'lulus')
                            @if ($errors->has('status_keputusan') || $errors->has('dana_disetujui') || $errors->has('masukan_reviewer') || $errors->has('catatan_keputusan'))
                                <div class="alert alert-danger" role="alert">
                                    <ul class="mb-0">
                                        @foreach (['status_keputusan', 'dana_disetujui', 'masukan_reviewer', 'catatan_keputusan'] as $errorKey)
                                            @foreach ($errors->get($errorKey) as $message)
                                                <li>{{ $message }}</li>
                                            @endforeach
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <p class="text-muted">
                                Proposal telah lulus pemeriksaan administrasi. Tetapkan hasil akhir seleksi dan catatan
                                keputusannya.
                            </p>
                            <form action="{{ route('admin.rekapitulasi.keputusan', $detailProposal) }}" method="POST">
                                @csrf
                                @method('PATCH')

                                <div class="mb-3">
                                    <label for="status_keputusan" class="form-label fw-semibold">Status Seleksi</label>
                                    <select id="status_keputusan" name="status_keputusan"
                                        class="form-select @error('status_keputusan') is-invalid @enderror" required>
                                        <option value="">Pilih status seleksi</option>
                                        <option value="Didanai" @selected(old('status_keputusan') === 'Didanai')>
                                            Didanai
                                        </option>
                                        <option value="Direvisi" @selected(old('status_keputusan') === 'Direvisi')>
                                            Direvisi
                                        </option>
                                        <option value="Ditolak" @selected(old('status_keputusan') === 'Ditolak')>
                                            Ditolak
                                        </option>
                                    </select>
                                    @error('status_keputusan')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="dana_disetujui" class="form-label fw-semibold">Dana Disetujui (Rp)</label>
                                    <input type="number" id="dana_disetujui" name="dana_disetujui" min="0" step="0.01"
                                        value="{{ old('dana_disetujui') }}"
                                        class="form-control @error('dana_disetujui') is-invalid @enderror"
                                        placeholder="Wajib diisi jika status Didanai">
                                    @error('dana_disetujui')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">Wajib diisi jika status seleksi Didanai.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="masukan_reviewer" class="form-label fw-semibold">Masukan Reviewer</label>
                                    <textarea id="masukan_reviewer" name="masukan_reviewer" rows="4" maxlength="5000"
                                        class="form-control @error('masukan_reviewer') is-invalid @enderror"
                                        placeholder="Tuliskan masukan reviewer atau alasan keputusan seleksi." required>{{ old('masukan_reviewer', old('catatan_keputusan')) }}</textarea>
                                    @error('masukan_reviewer')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <button type="submit" class="btn btn-success fw-semibold">
                                    <i class="bi bi-check-circle me-1"></i>Simpan Keputusan
                                </button>
                            </form>
                            <script>
                                (function () {
                                    const status = document.getElementById('status_keputusan');
                                    const dana = document.getElementById('dana_disetujui');
                                    const syncDana = () => {
                                        const required = status.value === 'Didanai';
                                        dana.required = required;
                                        if (!required) {
                                            dana.value = '';
                                        }
                                    };
                                    status.addEventListener('change', syncDana);
                                    syncDana();
                                })();
                            </script>
                        @else
                            <div class="alert alert-warning mb-0" role="status">
                                Keputusan akhir belum dapat ditetapkan. Proposal harus lulus pemeriksaan administrasi
                                terlebih dahulu.
                            </div>
                        @endif
                    </div>
                </section>

                @if ($detailProposal->status_keputusan === 'Didanai')
                    <section class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="fw-bold text-primary mb-0">
                                <i class="bi bi-file-earmark-pdf me-2"></i>Dokumen Kontrak
                            </h6>
                        </div>
                        <div class="card-body">
                            @if ($detailProposal->contract)
                                <div class="alert alert-success d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold">No. {{ $detailProposal->contract->contract_number }}</div>
                                        <small>
                                            Tanggal: {{ $detailProposal->contract->contract_date->format('d-m-Y') }} |
                                            {{ $detailProposal->contract->original_name }}
                                        </small>
                                    </div>
                                    <a href="{{ route('admin.rekapitulasi.kontrak.download', $detailProposal) }}"
                                        class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-download me-1"></i>Unduh
                                    </a>
                                </div>
                            @else
                                <p class="text-muted small">Belum ada dokumen kontrak.</p>
                            @endif

                            <form action="{{ route('admin.rekapitulasi.kontrak.store', $detailProposal) }}"
                                method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-5">
                                        <label for="contract_number" class="form-label fw-semibold">Nomor Kontrak</label>
                                        <input type="text" id="contract_number" name="contract_number"
                                            class="form-control @error('contract_number') is-invalid @enderror"
                                            value="{{ old('contract_number', $detailProposal->contract->contract_number ?? '') }}"
                                            maxlength="255" required>
                                        @error('contract_number')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label for="contract_date" class="form-label fw-semibold">Tanggal Kontrak</label>
                                        <input type="date" id="contract_date" name="contract_date"
                                            class="form-control @error('contract_date') is-invalid @enderror"
                                            value="{{ old('contract_date', optional($detailProposal->contract?->contract_date)->format('Y-m-d')) }}"
                                            required>
                                        @error('contract_date')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-3 d-flex align-items-end">
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="bi bi-upload me-1"></i>Simpan Kontrak
                                        </button>
                                    </div>
                                    <div class="col-12">
                                        <label for="contract_file" class="form-label fw-semibold">Dokumen Kontrak PDF</label>
                                        <input type="file" id="contract_file" name="contract_file"
                                            class="form-control @error('contract_file') is-invalid @enderror"
                                            accept="application/pdf,.pdf" required>
                                        @error('contract_file')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <div class="form-text">PDF, maksimal 10 MB.</div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </section>
                @endif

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

            <div class="col-lg-4">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold text-primary mb-0"><i class="bi bi-people me-2"></i>Tim Pelaksana</h6>
                    </div>
                    <div class="list-group list-group-flush">
                        @foreach ($anggota as $item)
                            @php
                                $isKetua = ($item->tipe ?? '') === 'Ketua';
                                $isNonDosen = ($item->tipe ?? '') === 'Non-Dosen';
                                $inisial = $isKetua ? 'D' : ($isNonDosen ? 'N' : 'A');
                            @endphp
                            <div class="list-group-item px-3 py-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-shrink-0 bg-light rounded-circle d-flex align-items-center justify-content-center text-primary fw-bold"
                                            style="width: 40px; height: 40px;">
                                            {{ substr($item->nama, 0, 1) }}
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.95rem;">
                                                {{ $item->nama }}</h6>
                                            <small class="text-muted">{{ $item->peran }}@if (! empty($item->instansi)) &middot; {{ $item->instansi }}@endif</small>
                                        </div>
                                    </div>
                                    @if ($isKetua)
                                        <span class="badge bg-primary rounded-pill">Ketua</span>
                                    @elseif ($isNonDosen)
                                        <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill">Non-Dosen</span>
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
    @include('shared.modal_luaran', ['lampiran' => $lampiran])

@endsection

@push('scripts')
    <script>
        function showValidationAlert() {
            Swal.fire({
                icon: 'warning',
                title: 'Belum Tersedia',
                text: 'Lembar pengesahan hanya dapat didownload jika proposal sudah selesai (Status: Didanai).',
                confirmButtonColor: '#378a75'
            });
        }

    </script>
@endpush
