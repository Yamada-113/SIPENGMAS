@extends('layouts.app')

@section('title', 'Form Pengajuan Proposal')

@section('content')
    @php
        $userHasSignature = !empty(Auth::user()->tanda_tangan);
    @endphp

    <div id="proposal-alert-container" aria-live="polite" aria-atomic="false"
        style="position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px; max-width: 400px;">
    </div>

    <div class="modal fade" id="modalUploadSignature" tabindex="-1" aria-hidden="true" data-bs-backdrop="static"
        data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-warning text-dark border-0">
                    <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Tanda Tangan
                        Diperlukan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="text-center mb-3">
                        <i class="bi bi-pen text-warning" style="font-size: 3rem;"></i>
                    </div>
                    <div class="alert alert-light border mb-3 small text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        Anda belum memiliki tanda tangan digital. Mohon unggah sekarang agar dapat dibubuhkan pada lembar
                        pengesahan secara otomatis.
                    </div>

                    <form id="formAjaxSignature" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="kategori" value="{{ $kategori }}">
                        <div class="card bg-light border-0 p-3 mb-3">
                            <label class="form-label fw-bold small text-muted">File Tanda Tangan</label>
                            <input type="file" class="form-control" id="ajax_tanda_tangan" name="tanda_tangan"
                                accept="image/png, image/jpeg, image/jpg" required>
                            <div class="form-text small text-muted">
                                <i class="bi bi-check-circle me-1"></i>Format: PNG/JPG (Max 2MB).<br>
                                <i class="bi bi-magic me-1"></i>Background putih akan otomatis dihapus.
                            </div>
                            <div id="ajax-error-msg" class="text-danger small mt-2 d-none fw-bold"></div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary fw-bold" id="btnSaveAjaxSignature">
                                <span id="btn-text-upload">Simpan & Lanjutkan Pengajuan</span>
                                <span id="btn-loader-upload" class="d-none">
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                    Memproses...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                Terdapat kolom yang belum diisi atau salah. Mohon periksa kembali.
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('warning'))
            <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
        @endif

        @if (! empty($reportWarningMessages ?? []))
            <div id="report-arrears-warning" class="alert alert-warning" role="alert">
                <strong>Peringatan tanggungan laporan:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($reportWarningMessages as $warningMessage)
                        <li>{{ $warningMessage }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <h1 class="mb-4 ms-4" style="font-weight: 600">Form Pengajuan Proposal</h1>

        <form action="{{ route('dosen.tesproposal.store') }}" method="POST" enctype="multipart/form-data"
            id="formPengajuan" novalidate>
            @csrf
            <input type="hidden" name="kategori" value="{{ $kategori }}">

            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0 fw-bold text-dark">Detail Proposal</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Tahun Pelaksanaan</label>
                            <input type="text" class="form-control bg-light" name="tahun_pelaksanaan"
                                value="{{ $selectedYear }}" readonly>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-bold">Skala Pelaksanaan</label>
                            <input type="text" class="form-control bg-light" value="{{ $selectedRole }}" readonly>
                            <input type="hidden" name="skala_pelaksanaan" value="{{ $selectedRole }}">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">Skema yang Dipilih</label>
                            <input type="text" class="form-control bg-light" value="{{ $namaSkema }}" disabled>
                            <input type="hidden" name="skema_id" value="{{ $skemaId }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0 fw-bold">Upload Proposal</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="upload_proposal" class="form-label">
                            Upload Proposal {{ $kategori }} Anda Disini (Tanpa Lembar Pengesahan) <span
                                class="text-danger">*</span>
                        </label>
                        <input type="file" required class="form-control @error('file_proposal') is-invalid @enderror"
                            id="upload_proposal" name="file_proposal" accept="application/pdf,.pdf"
                            aria-describedby="upload-proposal-help upload-proposal-preview upload-proposal-server-error upload-proposal-client-error">
                        <div id="upload-proposal-help" class="form-text text-muted">
                            Format yang diizinkan: PDF. Maksimal ukuran file: 10MB.
                        </div>
                        <div id="upload-proposal-preview" class="border rounded bg-light p-3 mt-2 d-none"
                            role="status" aria-live="polite">
                            <div class="fw-semibold">
                                <i class="bi bi-file-earmark-pdf text-danger me-1" aria-hidden="true"></i>
                                <span id="upload-proposal-file-name"></span>
                            </div>
                            <small id="upload-proposal-file-size" class="text-muted"></small>
                        </div>
                        <div id="upload-proposal-server-error" class="invalid-feedback">
                            @error('file_proposal') {{ $message }} @else File proposal wajib diunggah. @enderror
                        </div>
                        <div id="upload-proposal-client-error" class="invalid-feedback" role="alert" hidden></div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0 fw-bold">1. Identitas Usulan</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label for="judul" class="form-label">Judul <span class="text-danger">*</span></label>
                            <small id="judul-counter" class="form-text text-muted">0/300</small>
                        </div>
                        <textarea required class="form-control @error('judul') is-invalid @enderror" name="judul" id="judul"
                            rows="3" maxlength="300">{{ old('judul') }}</textarea>
                        <div class="invalid-feedback">
                            @error('judul') {{ $message }} @else Judul wajib diisi. @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="jenis_kegiatan_id" class="form-label fw-bold">
                            Jenis Kegiatan <span class="text-danger">*</span>
                        </label>
                        <select required class="form-select @error('jenis_kegiatan_id') is-invalid @enderror"
                            name="jenis_kegiatan_id" id="jenis_kegiatan_id">
                            <option value="" disabled {{ old('jenis_kegiatan_id') ? '' : 'selected' }}>
                                -- Pilih Jenis Kegiatan --
                            </option>
                            @forelse ($jenisKegiatan as $jenis)
                                <option value="{{ $jenis->id }}"
                                    {{ old('jenis_kegiatan_id') == $jenis->id ? 'selected' : '' }}>
                                    {{ $jenis->nama }}
                                </option>
                            @empty
                                <option value="" disabled>Tidak ada jenis kegiatan aktif</option>
                            @endforelse
                        </select>
                        <div class="invalid-feedback">
                            @error('jenis_kegiatan_id')
                                {{ $message }}
                            @else
                                Jenis kegiatan wajib dipilih.
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label for="abstrak" class="form-label">Abstrak <span class="text-danger">*</span></label>
                            <small id="abstrak-counter" class="form-text text-muted">0/500</small>
                        </div>
                        <textarea required class="form-control @error('abstrak') is-invalid @enderror" name="abstrak" id="abstrak"
                            rows="4" maxlength="500">{{ old('abstrak') }}</textarea>
                        <div class="invalid-feedback">
                            @error('abstrak') {{ $message }} @else Abstrak wajib diisi. @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label for="keyword-entry" class="form-label">Keyword <span class="text-danger">*</span></label>
                            <small id="keyword-counter" class="form-text text-muted">0/150</small>
                        </div>
                        <div id="keyword-input-shell"
                            class="keyword-input-shell d-flex flex-wrap align-items-center gap-2 border rounded p-2 {{ $errors->has('keyword') ? 'border-danger' : 'border-secondary' }}">
                            <div id="keyword-tags" class="d-flex flex-wrap gap-2" role="list"
                                aria-label="Keyword yang dipilih"></div>
                            <input type="text" class="form-control keyword-entry border-0 shadow-none px-1"
                                id="keyword-entry" autocomplete="off" aria-describedby="keyword-help keyword-client-error"
                                aria-invalid="{{ $errors->has('keyword') ? 'true' : 'false' }}">
                        </div>
                        <input type="hidden" name="keyword" id="keyword" value="{{ old('keyword') }}">
                        <div id="keyword-help" class="form-text">Ketik keyword lalu tekan Enter untuk menambahkannya.</div>
                        <div id="keyword-client-error" class="small text-danger mt-1" role="alert" hidden></div>
                        @error('keyword')
                            <div id="keyword-server-error" class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                    <style>
                        .keyword-input-shell {
                            min-height: 48px;
                        }

                        .keyword-input-shell:focus-within {
                            border-color: #198754 !important;
                            box-shadow: 0 0 0 .2rem rgba(25, 135, 84, .15);
                        }

                        .keyword-chip {
                            border-radius: 50px;
                        }

                        .keyword-chip-remove {
                            border: 0;
                            padding: 0;
                            background: transparent;
                            color: inherit;
                            line-height: 1;
                        }

                        .keyword-entry {
                            flex: 1 1 12rem;
                            min-width: 8rem;
                        }
                    </style>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Periode Kegiatan <span class="text-danger">*</span></label>
                            <select class="form-select @error('periode_kegiatan') is-invalid @enderror"
                                name="periode_kegiatan">
                                <option value="1" {{ old('periode_kegiatan') == 1 ? 'selected' : '' }}>1 Tahun</option>
                                <option value="2" {{ old('periode_kegiatan') == 2 ? 'selected' : '' }}>2 Tahun</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Bidang Fokus</label>
                            <input type="text" class="form-control bg-light" name="bidang_fokus"
                                value="Teknologi Informasi" readonly maxlength="50">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jumlah Tendik</label>
                            <input type="text"
                                class="form-control input-rupiah @error('jumlah_tendik') is-invalid @enderror"
                                name="jumlah_tendik" maxlength="3" placeholder="0" value="{{ old('jumlah_tendik') }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jumlah Mahasiswa</label>
                            <input type="text"
                                class="form-control input-rupiah @error('jumlah_mahasiswa') is-invalid @enderror"
                                name="jumlah_mahasiswa" maxlength="3" placeholder="0" value="{{ old('jumlah_mahasiswa') }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0 fw-bold">2. Atribut Usulan & Mitra</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label for="rumpun_ilmu" class="form-label mb-1">Rumpun Ilmu <span class="text-danger">*</span></label>
                            <small id="rumpun_ilmu-counter" class="form-text text-muted">0/50</small>
                        </div>
                        <input required type="text" class="form-control @error('rumpun_ilmu') is-invalid @enderror"
                            id="rumpun_ilmu" name="rumpun_ilmu" value="{{ old('rumpun_ilmu') }}" maxlength="50">
                        <div class="invalid-feedback">
                            @error('rumpun_ilmu') {{ $message }} @else Rumpun ilmu wajib diisi. @enderror
                        </div>
                    </div>
                    <hr>
                    <h6 class="fw-bold">MITRA</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <label for="mitra_nama" class="form-label mb-1">Nama Institusi <span class="text-danger">*</span></label>
                                <small id="mitra_nama-counter" class="form-text text-muted">0/50</small>
                            </div>
                            <input required type="text"
                                class="form-control @error('nama_institusi_mitra') is-invalid @enderror"
                                name="nama_institusi_mitra" id="mitra_nama" value="{{ old('nama_institusi_mitra') }}"
                                maxlength="50">
                            <div class="invalid-feedback">
                                @error('nama_institusi_mitra') {{ $message }} @else Nama mitra wajib diisi. @enderror
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <label for="mitra_penanggung_jawab" class="form-label mb-1">Penanggung Jawab</label>
                                <small id="mitra_penanggung_jawab-counter" class="form-text text-muted">0/50</small>
                            </div>
                            <input type="text"
                                class="form-control @error('penanggung_jawab_mitra') is-invalid @enderror"
                                name="penanggung_jawab_mitra" id="mitra_penanggung_jawab"
                                value="{{ old('penanggung_jawab_mitra') }}" maxlength="50">
                            <div class="invalid-feedback">
                                @error('penanggung_jawab_mitra') {{ $message }} @else Penanggung jawab mitra wajib diisi. @enderror
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label for="mitra_alamat" class="form-label mb-1">Alamat <span class="text-danger">*</span></label>
                            <small id="mitra_alamat-counter" class="form-text text-muted">0/250</small>
                        </div>
                        <textarea required class="form-control @error('alamat_mitra') is-invalid @enderror" name="alamat_mitra"
                            id="mitra_alamat" rows="3" maxlength="250">{{ old('alamat_mitra') }}</textarea>
                        <div class="invalid-feedback">
                            @error('alamat_mitra') {{ $message }} @else Alamat mitra wajib diisi. @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-4" id="card-anggota-dosen">
                <div class="card-header bg-light">
                    <h6 class="mb-0 fw-bold">3. Penambahan Anggota {{ $kategori }} <span class="text-danger">*</span></h6>
                </div>
                <div class="card-body">
                    <div id="error-anggota-dosen" class="alert alert-danger {{ $errors->has('anggota_dosen') ? '' : 'd-none' }} p-2 mb-3">
                        <small><i class="bi bi-exclamation-circle me-1"></i> Wajib menambahkan minimal 1 Anggota Dosen.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nomor Induk Pegawai (NIP)</label>
                        <div class="input-group">
                            <input type="text" class="form-control only-number" id="nidn_input" inputmode="numeric"
                                maxlength="20">
                            <button type="button" class="btn btn-success" id="btnCheckNIDN">Check</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label mb-1">Nama</label>
                        <input type="text" class="form-control bg-light" id="nama_dosen_form" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label mb-1">Fakultas</label>
                        <select class="form-select" id="fakultas_dosen_form">
                            <option value="" selected disabled>-- Pilih Fakultas --</option>
                            @foreach ($dataFakultas as $fakultas)
                                <option value="{{ $fakultas->nama }}" data-prodis="{{ json_encode($fakultas->prodis) }}">
                                    {{ $fakultas->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label mb-1">Program Studi</label>
                        <select class="form-select" id="prodi_dosen_form" disabled>
                            <option value="" selected disabled>-- Pilih Fakultas Terlebih Dahulu --</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label mb-1">Peran Personil</label>
                        <input type="text" class="form-control bg-light" id="peran_dosen_form" readonly>
                    </div>
                    <div class="d-flex justify-content-end mb-4 align-items-center">
                        <button class="btn btn-success" type="button" id="btnTambahDosen">Tambahkan Anggota</button>
                    </div>
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Nama & NIP</th>
                                <th>Fakultas</th>
                                <th>Prodi</th>
                                <th>Peran</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tabelAnggotaDosen">
                            @if (old('anggota_dosen'))
                                @foreach (old('anggota_dosen') as $index => $dosen)
                                    <tr>
                                        <td class="text-center row-number">{{ $loop->iteration }}</td>
                                        <td>
                                            <strong>{{ $dosen['nama'] }}</strong><br>
                                            <small>{{ $dosen['nidn'] }}</small>
                                            <input type="hidden" name="anggota_dosen[{{ $index }}][nidn]" value="{{ $dosen['nidn'] }}">
                                            <input type="hidden" name="anggota_dosen[{{ $index }}][nama]" value="{{ $dosen['nama'] }}">
                                            <input type="hidden" name="anggota_dosen[{{ $index }}][fakultas_dosen]" value="{{ $dosen['fakultas_dosen'] }}">
                                            <input type="hidden" name="anggota_dosen[{{ $index }}][prodi_dosen]" value="{{ $dosen['prodi_dosen'] }}">
                                            <input type="hidden" name="anggota_dosen[{{ $index }}][peran]" value="{{ $dosen['peran'] }}">
                                        </td>
                                        <td>{{ $dosen['fakultas_dosen'] }}</td>
                                        <td>{{ $dosen['prodi_dosen'] }}</td>
                                        <td><div class="role-text">{{ $dosen['peran'] }}</div></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-danger btn-sm remove-row">Hapus</button>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                    <div id="validation-anggota-dosen" class="invalid-feedback" role="alert"></div>
                </div>
            </div>

            <div class="card shadow-sm mb-4" id="card-anggota-mhs">
                <div class="card-header bg-light">
                    <h6 class="mb-0 fw-bold">4. Penambahan Anggota Mahasiswa <span class="text-danger">*</span></h6>
                </div>
                <div class="card-body">
                    <div id="error-anggota-mhs" class="alert alert-danger {{ $errors->has('anggota_mhs') ? '' : 'd-none' }} p-2 mb-3">
                        <small><i class="bi bi-exclamation-circle me-1"></i> Minimal 1 anggota mahasiswa wajib ditambahkan</small>
                    </div>
                    <div id="student-requirement-indicator" class="alert alert-warning p-2 mb-3" role="status"
                        aria-live="polite"></div>

                    <div class="mb-3">
                        <label class="form-label mb-1">Nomor Pokok Mahasiswa (NPM)</label>
                        <div class="input-group">
                            <input type="text" class="form-control only-number" id="npm_input" inputmode="numeric"
                                maxlength="20">
                            <button type="button" class="btn btn-success" id="btnCheckNPM">Check</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label mb-1">Nama</label>
                        <input type="text" class="form-control bg-light" id="nama_mhs_form" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label mb-1">Program Studi</label>
                        <select class="form-select" id="prodi_mhs_form">
                            <option value="Teknik Informatika" selected>Teknik Informatika</option>
                            @foreach ($prodis as $prodi)
                                @if ($prodi->nama !== 'Teknik Informatika')
                                    <option value="{{ $prodi->nama }}">{{ $prodi->nama }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label mb-1">Peran Personil</label>
                        <input type="text" class="form-control bg-light" id="peran_mhs_form" readonly>
                    </div>
                    <button type="button" class="btn btn-success float-end mb-3" id="btnTambahMhs">Tambahkan Mahasiswa</button>
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Nama & NPM</th>
                                <th>Prodi</th>
                                <th>Peran</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tabelAnggotaMhs">
                            @if (old('anggota_mhs'))
                                @foreach (old('anggota_mhs') as $index => $mhs)
                                    <tr>
                                        <td class="text-center row-number">{{ $loop->iteration }}</td>
                                        <td>
                                            <strong>{{ $mhs['nama'] }}</strong><br>
                                            <small>{{ $mhs['npm'] }}</small>
                                            <input type="hidden" name="anggota_mhs[{{ $index }}][npm]" value="{{ $mhs['npm'] }}">
                                            <input type="hidden" name="anggota_mhs[{{ $index }}][nama]" value="{{ $mhs['nama'] }}">
                                            <input type="hidden" name="anggota_mhs[{{ $index }}][prodi]" value="{{ $mhs['prodi'] }}">
                                            <input type="hidden" name="anggota_mhs[{{ $index }}][peran]" value="{{ $mhs['peran'] }}">
                                        </td>
                                        <td>{{ $mhs['prodi'] }}</td>
                                        <td><div class="role-text">{{ $mhs['peran'] }}</div></td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-danger btn-sm remove-row">Hapus</button>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                    <div id="validation-anggota-mhs" class="invalid-feedback" role="alert"></div>
                </div>
            </div>

            <div class="card shadow-sm mb-4" id="card-anggota-non-dosen">
                <div class="card-header bg-light">
                    <h6 class="mb-0 fw-bold">Tambahan Anggota Non-Dosen (Opsional)</h6>
                </div>
                <div class="card-body">
                    <div id="error-anggota-non-dosen" class="alert alert-danger {{ $errors->has('anggota_non_dosen') ? '' : 'd-none' }} p-2 mb-3">
                        <small><i class="bi bi-exclamation-circle me-1"></i> Periksa data anggota non-dosen yang diisi.</small>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label mb-1" for="non_dosen_nama">Nama</label>
                            <input type="text" class="form-control" id="non_dosen_nama" maxlength="100" placeholder="Nama anggota non-dosen">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" for="non_dosen_instansi">Instansi</label>
                            <input type="text" class="form-control" id="non_dosen_instansi" maxlength="100" placeholder="Instansi / lembaga">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" for="non_dosen_peran">Peran</label>
                            <input type="text" class="form-control" id="non_dosen_peran" maxlength="50" placeholder="Contoh: Mitra, Teknisi, Masyarakat">
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mb-3">
                        <button type="button" class="btn btn-success" id="btnTambahNonDosen">Tambahkan Anggota Non-Dosen</button>
                    </div>
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>Instansi</th>
                                <th>Peran</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tabelAnggotaNonDosen">
                            @if (old('anggota_non_dosen'))
                                @foreach (old('anggota_non_dosen') as $index => $nonDosen)
                                    <tr>
                                        <td class="text-center row-number">{{ $loop->iteration }}</td>
                                        <td>
                                            {{ $nonDosen['nama'] ?? '' }}
                                            <input type="hidden" name="anggota_non_dosen[{{ $index }}][nama]" value="{{ $nonDosen['nama'] ?? '' }}">
                                            <input type="hidden" name="anggota_non_dosen[{{ $index }}][jenis]" value="{{ $nonDosen['jenis'] ?? 'non_dosen' }}">
                                        </td>
                                        <td>
                                            {{ $nonDosen['instansi'] ?? '' }}
                                            <input type="hidden" name="anggota_non_dosen[{{ $index }}][instansi]" value="{{ $nonDosen['instansi'] ?? '' }}">
                                        </td>
                                        <td>
                                            {{ $nonDosen['peran'] ?? '' }}
                                            <input type="hidden" name="anggota_non_dosen[{{ $index }}][peran]" value="{{ $nonDosen['peran'] ?? '' }}">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-danger btn-sm remove-non-dosen-row">Hapus</button>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                    <div id="validation-anggota-non-dosen" class="invalid-feedback" role="alert"></div>
                </div>
            </div>

            <div class="card shadow-sm mb-4" id="card-rab">
                <div class="card-header bg-light">
                    <h6 class="mb-0 fw-bold">5. Rencana Anggaran Biaya</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="honor" class="form-label">Honor <span class="text-danger">*</span></label>
                            <input type="text" required
                                class="form-control input-rupiah rab-item @error('honor') is-invalid @enderror"
                                name="honor" id="honor" placeholder="2.000.000" value="{{ old('honor') }}">
                            <div class="invalid-feedback">
                                @error('honor') {{ $message }} @else Honor wajib diisi. @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="biaya_inovasi" class="form-label">Biaya Inovasi <span class="text-danger">*</span></label>
                            <input type="text" required
                                class="form-control input-rupiah rab-item @error('biaya_inovasi') is-invalid @enderror"
                                name="biaya_inovasi" id="biaya_inovasi" placeholder="2.000.000" value="{{ old('biaya_inovasi') }}">
                            <div class="invalid-feedback">
                                @error('biaya_inovasi') {{ $message }} @else Biaya inovasi wajib diisi. @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="perjalanan_transportasi" class="form-label">Perjalanan atau Transportasi <span class="text-danger">*</span></label>
                            <input type="text" required
                                class="form-control input-rupiah rab-item @error('perjalanan_transportasi') is-invalid @enderror"
                                name="perjalanan_transportasi" id="perjalanan_transportasi" placeholder="2.000.000" value="{{ old('perjalanan_transportasi') }}">
                            <div class="invalid-feedback">
                                @error('perjalanan_transportasi') {{ $message }} @else Biaya perjalanan atau transportasi wajib diisi. @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="luaran" class="form-label">Luaran <span class="text-danger">*</span></label>
                            <input type="text" required
                                class="form-control input-rupiah rab-item @error('luaran') is-invalid @enderror"
                                name="luaran" id="luaran" placeholder="2.000.000" value="{{ old('luaran') }}">
                            <div class="invalid-feedback">
                                @error('luaran') {{ $message }} @else Biaya luaran wajib diisi. @enderror
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <span class="fw-bold text-success fs-6">Total Anggaran (Rp)</span>
                        </div>
                        <div class="col-md-6 d-flex justify-content-md-end">
                            <input type="text" class="form-control text-end fw-bold bg-light" style="max-width: 260px;"
                                id="total_anggaran_display" name="total_anggaran" value="{{ old('total_anggaran', '0') }}" readonly>
                        </div>
                    </div>
                    <div id="budget-limit-indicator" class="alert alert-info mt-3 mb-0" role="status" aria-live="polite"
                        data-budget-maximum="{{ $paguMaksimum }}">
                        <div class="fw-bold">
                            Pagu maksimum skema terpilih:
                            <span id="budget-limit-value">Rp{{ number_format($paguMaksimum, 0, ',', '.') }}</span>
                        </div>
                        <div id="budget-validation-status" class="small mt-1">
                            Total usulan anggaran akan divalidasi terhadap pagu maksimum.
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-4" id="card-pengesahan">
                <div class="card-header bg-light">
                    <h6 class="mb-0 fw-bold">6. Pengesahan</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="kota_pengesahan" class="form-label">Kota <span class="text-danger">*</span></label>
                        <input type="text" required
                            class="form-control @error('kota_pengesahan') is-invalid @enderror"
                            name="kota_pengesahan" id="kota_pengesahan" maxlength="20" placeholder="Jakarta"
                            value="{{ old('kota_pengesahan') }}">
                        <div class="d-flex justify-content-between">
                            <div class="invalid-feedback">
                                @error('kota_pengesahan') {{ $message }} @else Kota wajib diisi. @enderror
                            </div>
                            <small id="kota_pengesahan-counter" class="form-text text-muted ms-auto">0/20</small>
                        </div>
                    </div>

                    <div class="row g-4 mt-1">
                        <div class="col-md-6">
                            <h6 class="fw-bold mb-3">Pihak yang Mengetahui <span class="text-danger">*</span></h6>

                            <div class="mb-3">
                                <label for="mengetahui_nip" class="form-label">NIP</label>
                                <input type="text"
                                    class="form-control only-number @error('mengetahui_nip') is-invalid @enderror"
                                    name="mengetahui_nip" id="mengetahui_nip" value="{{ old('mengetahui_nip') }}">
                            </div>

                            <div class="mb-3">
                                <label for="mengetahui_nama" class="form-label">Nama Lengkap</label>
                                <input type="text"
                                    class="form-control @error('mengetahui_nama') is-invalid @enderror"
                                    name="mengetahui_nama" id="mengetahui_nama" value="{{ old('mengetahui_nama') }}">
                            </div>

                            <div class="mb-3">
                                <label for="mengetahui_jabatan" class="form-label">Jabatan</label>
                                <input type="text"
                                    class="form-control @error('mengetahui_jabatan') is-invalid @enderror"
                                    name="mengetahui_jabatan" id="mengetahui_jabatan" value="{{ old('mengetahui_jabatan') }}">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h6 class="fw-bold mb-3">Pihak yang Menyetujui <span class="text-danger">*</span></h6>

                            <div class="mb-3">
                                <label for="menyetujui_nip" class="form-label">NIP</label>
                                <input type="text"
                                    class="form-control only-number @error('menyetujui_nip') is-invalid @enderror"
                                    name="menyetujui_nip" id="menyetujui_nip" value="{{ old('menyetujui_nip') }}">
                            </div>

                            <div class="mb-3">
                                <label for="menyetujui_nama" class="form-label">Nama Lengkap</label>
                                <input type="text"
                                    class="form-control @error('menyetujui_nama') is-invalid @enderror"
                                    name="menyetujui_nama" id="menyetujui_nama" value="{{ old('menyetujui_nama') }}">
                            </div>

                            <div class="mb-3">
                                <label for="menyetujui_jabatan" class="form-label">Jabatan</label>
                                <input type="text"
                                    class="form-control @error('menyetujui_jabatan') is-invalid @enderror"
                                    name="menyetujui_jabatan" id="menyetujui_jabatan" value="{{ old('menyetujui_jabatan') }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <section class="card border-primary shadow-sm mb-3" id="proposal-submission-summary"
                aria-labelledby="proposal-submission-summary-title">
                <div class="card-body">
                    <h6 class="fw-bold text-primary" id="proposal-submission-summary-title">
                        Ringkasan kelengkapan sebelum mengajukan
                    </h6>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-3">
                            Data proposal, anggota dosen, dan pengesahan
                            <span class="badge bg-secondary" id="requirement-metadata-status">Perlu dilengkapi</span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-3">
                            Anggaran terisi dan sesuai pagu skema
                            <span class="badge bg-secondary" id="requirement-budget-status">Perlu dilengkapi</span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-3">
                            Minimal satu anggota mahasiswa (NPM 10 digit)
                            <span class="badge bg-secondary" id="requirement-student-status">Perlu dilengkapi</span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-3">
                            Berkas proposal PDF dipilih (maksimal 10 MB)
                            <span class="badge bg-secondary" id="requirement-pdf-status">Perlu dilengkapi</span>
                        </li>
                    </ul>
                    <p class="small text-muted mb-0 mt-3" id="submission-summary-status" role="status" aria-live="polite">
                        Lengkapi syarat formulir. Server tetap memvalidasi NPM dan isi PDF saat pengajuan.
                    </p>
                </div>
            </section>

            <div class="d-flex justify-content-end mb-5">
                <button type="submit" class="btn btn-primary d-flex align-items-center gap-2" id="btnSubmitProposal">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
                        class="bi bi-send-fill" viewBox="0 0 16 16" aria-hidden="true">
                        <path
                            d="M15.964.686a.5.5 0 0 0-.65-.65L.767 5.855H.766l-.452.18a.5.5 0 0 0-.082.887l.41.26.001.002 4.995 3.178 3.178 4.995.002.002.26.41a.5.5 0 0 0 .886-.083l6-15Zm-1.833 1.89L6.637 10.07l-.215-.338a.5.5 0 0 0-.154-.154l-.338-.215 7.494-7.494 1.178-.471-.47 1.178Z" />
                    </svg>
                    <span id="btnSubmitProposalText">Ajukan Proposal {{ $kategori }}</span>
                    <span id="btnSubmitProposalLoader" class="d-none">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        Memproses...
                    </span>
                </button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function notifyRight(message, type = 'danger') {
                const container = document.getElementById('proposal-alert-container');
                if (!container) {
                    alert(message);
                    return;
                }

                const alertEl = document.createElement('div');
                alertEl.className = `alert alert-${type} alert-dismissible fade show shadow-sm mb-2`;
                alertEl.setAttribute('role', 'alert');
                const content = document.createElement('div');
                content.className = 'd-flex align-items-center';
                const icon = document.createElement('i');
                icon.className = `bi ${type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'} me-2`;
                const text = document.createElement('div');
                text.textContent = message;
                content.append(icon, text);

                const closeButton = document.createElement('button');
                closeButton.type = 'button';
                closeButton.className = 'btn-close';
                closeButton.setAttribute('aria-label', 'Tutup');
                closeButton.addEventListener('click', () => alertEl.remove());
                alertEl.append(content, closeButton);

                container.appendChild(alertEl);

                setTimeout(() => {
                    alertEl.classList.remove('show');
                    setTimeout(() => alertEl.remove(), 200);
                }, 4000);
            }

            const proposalForm = document.getElementById('formPengajuan');
            const draftKey = `proposal_draft:${window.location.pathname}:${window.location.search}`;

            const saveProposalDraft = () => {
                if (!proposalForm) return;

                const fields = Array.from(proposalForm.elements).map((control) => ({
                    name: control.name || '',
                    type: control.type || '',
                    value: control.type === 'file' ? '' : (control.value ?? ''),
                    checked: control.checked ?? false,
                })).filter((field) =>
                    field.name &&
                    field.type !== 'file' &&
                    !field.name.includes('[')
                );

                const draft = {
                    fields,
                    dosenRows: document.getElementById('tabelAnggotaDosen')?.innerHTML || '',
                    mahasiswaRows: document.getElementById('tabelAnggotaMhs')?.innerHTML || '',
                };

                try {
                    sessionStorage.setItem(draftKey, JSON.stringify(draft));
                } catch (error) {
                    // Penyimpanan draft bersifat tambahan; formulir tetap dapat digunakan tanpa fitur ini.
                }
            };

            const restoreProposalDraft = () => {
                let draft;
                try {
                    draft = JSON.parse(sessionStorage.getItem(draftKey) || 'null');
                } catch (error) {
                    draft = null;
                }
                if (!draft) return;

                if (Array.isArray(draft.fields)) {
                    const controls = Array.from(proposalForm?.elements || []);
                    draft.fields.forEach((saved) => {
                        const control = controls.find((item) =>
                            item.name === saved.name &&
                            item.type === (saved.type || item.type) &&
                            (item.type === 'radio' || item.type === 'checkbox' ? item.checked === false : true)
                        );
                        if (!control) return;

                        if (control.type === 'radio' || control.type === 'checkbox') {
                            control.checked = Boolean(saved.checked);
                        } else if (control.type !== 'file') {
                            control.value = saved.value;
                        }
                    });
                }

                const dosenRows = document.getElementById('tabelAnggotaDosen');
                const mahasiswaRows = document.getElementById('tabelAnggotaMhs');
                if (draft.dosenRows && dosenRows) dosenRows.innerHTML = draft.dosenRows;
                if (draft.mahasiswaRows && mahasiswaRows) mahasiswaRows.innerHTML = draft.mahasiswaRows;
            };

            const hasValidationContext = @json($errors->any() || old() !== []);
            if (hasValidationContext) {
                restoreProposalDraft();
            } else {
                try {
                    sessionStorage.removeItem(draftKey);
                } catch (error) {
                    // Draft lama tidak dipakai saat membuka pengajuan baru.
                }
            }

            proposalForm?.addEventListener('input', saveProposalDraft);
            proposalForm?.addEventListener('change', saveProposalDraft);
            proposalForm?.addEventListener('click', () => {
                window.setTimeout(saveProposalDraft, 0);
            });
            window.addEventListener('beforeunload', saveProposalDraft);

            const keywordField = document.getElementById('keyword');
            const keywordEntry = document.getElementById('keyword-entry');
            const keywordTagsContainer = document.getElementById('keyword-tags');
            const keywordInputShell = document.getElementById('keyword-input-shell');
            const keywordCounter = document.getElementById('keyword-counter');
            const keywordClientError = document.getElementById('keyword-client-error');
            const keywordServerError = document.getElementById('keyword-server-error');
            const keywordLimit = 150;
            const initialKeywordValue = keywordField.value.trim();
            let keywordValues = initialKeywordValue
                ? initialKeywordValue.split(',').map((keyword) => keyword.trim()).filter(Boolean)
                : [];
            keywordValues = keywordValues.filter((keyword, index, values) => values.findIndex((value) =>
                value.toLocaleLowerCase() === keyword.toLocaleLowerCase()) === index);

            if (keywordValues.join(', ').length > keywordLimit) {
                keywordValues = initialKeywordValue ? [initialKeywordValue] : [];
            }

            const serializeKeywords = (values = keywordValues) => values.join(', ');

            const updateKeywordState = () => {
                const serialized = serializeKeywords();
                const pending = keywordEntry.value.trim();
                const pendingKeywords = pending ? pending.split(',').map((keyword) => keyword.trim()).filter(Boolean) : [];
                const pendingLength = pendingKeywords.length
                    ? (keywordValues.length ? 2 : 0) + pendingKeywords.join(', ').length
                    : 0;

                keywordField.value = serialized;
                keywordCounter.textContent = `${serialized.length + pendingLength}/${keywordLimit}`;
                keywordEntry.maxLength = Math.max(0, keywordLimit - serialized.length - (keywordValues.length ? 2 : 0));
            };

            const showKeywordError = (message) => {
                keywordClientError.textContent = message;
                keywordClientError.hidden = !message;
                if (!message) keywordServerError?.remove();
                keywordEntry.setAttribute('aria-invalid', message ? 'true' : 'false');
                keywordInputShell.classList.toggle('border-danger', Boolean(message));
                keywordInputShell.classList.toggle('border-secondary', !message);
            };

            const renderKeywordTags = () => {
                keywordTagsContainer.replaceChildren();

                keywordValues.forEach((keyword, index) => {
                    const chip = document.createElement('span');
                    chip.className = 'keyword-chip badge bg-success text-white d-inline-flex align-items-center gap-2 px-3 py-2';
                    chip.setAttribute('role', 'listitem');

                    const label = document.createElement('span');
                    label.textContent = keyword;

                    const removeButton = document.createElement('button');
                    removeButton.type = 'button';
                    removeButton.className = 'keyword-chip-remove';
                    removeButton.setAttribute('aria-label', `Hapus keyword ${keyword}`);
                    removeButton.textContent = '×';
                    removeButton.addEventListener('click', () => {
                        keywordValues.splice(index, 1);
                        showKeywordError('');
                        renderKeywordTags();
                        updateKeywordState();
                        keywordEntry.focus();
                    });

                    chip.append(label, removeButton);
                    keywordTagsContainer.appendChild(chip);
                });
            };

            const commitPendingKeyword = () => {
                const pending = keywordEntry.value.trim();
                if (!pending) return true;

                const existing = new Set(keywordValues.map((keyword) => keyword.toLocaleLowerCase()));
                const additions = pending.split(',').map((keyword) => keyword.trim()).filter(Boolean)
                    .filter((keyword) => {
                        const normalized = keyword.toLocaleLowerCase();
                        if (existing.has(normalized)) return false;
                        existing.add(normalized);
                        return true;
                    });

                if (!additions.length) {
                    keywordEntry.value = '';
                    showKeywordError('Keyword tersebut sudah ditambahkan.');
                    updateKeywordState();
                    return true;
                }

                const nextValues = [...keywordValues, ...additions];
                if (serializeKeywords(nextValues).length > keywordLimit) {
                    showKeywordError('Total keyword maksimal 150 karakter.');
                    return false;
                }

                keywordValues = nextValues;
                keywordEntry.value = '';
                showKeywordError('');
                renderKeywordTags();
                updateKeywordState();
                saveProposalDraft();
                return true;
            };

            keywordEntry.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    commitPendingKeyword();
                }
            });
            keywordEntry.addEventListener('input', () => {
                showKeywordError('');
                updateKeywordState();
            });
            keywordInputShell.addEventListener('click', (event) => {
                if (!event.target.closest('.keyword-chip-remove')) keywordEntry.focus();
            });
            renderKeywordTags();
            updateKeywordState();

            const submitButton = document.getElementById('btnSubmitProposal');
            const submitButtonText = document.getElementById('btnSubmitProposalText');
            const submitButtonLoader = document.getElementById('btnSubmitProposalLoader');
            const proposalFileInput = document.getElementById('upload_proposal');
            const proposalFilePreview = document.getElementById('upload-proposal-preview');
            const proposalFileName = document.getElementById('upload-proposal-file-name');
            const proposalFileSize = document.getElementById('upload-proposal-file-size');
            const proposalFileClientError = document.getElementById('upload-proposal-client-error');
            const maximumProposalFileSize = 10 * 1024 * 1024;
            const budgetLimitIndicator = document.getElementById('budget-limit-indicator');
            const budgetValidationStatus = document.getElementById('budget-validation-status');
            const budgetMaximumValue = budgetLimitIndicator.dataset.budgetMaximum;
            if (!/^\d+$/.test(budgetMaximumValue) || BigInt(budgetMaximumValue) <= 0n) {
                throw new Error('Pagu maksimum skema tidak valid.');
            }
            const budgetMaximum = BigInt(budgetMaximumValue);
            let isSubmitting = false;
            let submissionSucceeded = false;
            const validationFeedbackOriginals = new WeakMap();

            proposalForm?.addEventListener('keydown', (event) => {
                const target = event.target;
                const nonTextInputTypes = ['button', 'checkbox', 'file', 'image', 'radio', 'reset', 'submit'];

                if (event.key !== 'Enter' ||
                    !(target instanceof HTMLInputElement) ||
                    nonTextInputTypes.includes(target.type)) {
                    return;
                }

                event.preventDefault();
            });

            const clearMemberValidation = (group) => {
                const feedback = document.getElementById(`validation-anggota-${group}`);
                if (!feedback) return;
                feedback.textContent = '';
                feedback.classList.remove('d-block');
            };

            const getFieldControl = (fieldName) => {
                if (fieldName === 'keyword') return keywordEntry;

                const [root, ...nested] = fieldName.split('.');
                const inputName = root + nested.map((part) => `[${part}]`).join('');
                return Array.from(proposalForm.elements).find((element) => element.name === inputName) || null;
            };

            const getVisibleFieldControl = (fieldName) => {
                const control = getFieldControl(fieldName);
                if (!control || control.type !== 'hidden') return control;
                return control.previousElementSibling || control.parentElement.querySelector('.form-control');
            };

            const clearValidationForField = (fieldName) => {
                const control = getVisibleFieldControl(fieldName);
                if (!control) return;

                if (control.dataset.ajaxValidationField) {
                    control.classList.remove('is-invalid');
                    control.removeAttribute('data-ajax-validation-field');
                    if (control.id === 'keyword-entry') {
                        control.setAttribute('aria-invalid', 'false');
                    } else {
                        control.removeAttribute('aria-invalid');
                    }
                }

                const wrapper = control.closest('.mb-3') || control.closest('.col-md-6') || control.parentElement;
                wrapper.querySelectorAll('.invalid-feedback').forEach((feedback) => {
                    if (feedback.classList.contains('ajax-validation-feedback')) {
                        feedback.remove();
                        return;
                    }
                    const original = validationFeedbackOriginals.get(feedback);
                    if (!original) return;
                    feedback.innerHTML = original.html;
                    feedback.className = original.className;
                    validationFeedbackOriginals.delete(feedback);
                });
            };

            const clearAjaxValidationErrors = () => {
                proposalForm.querySelectorAll('[data-ajax-validation-field]').forEach((control) => {
                    control.classList.remove('is-invalid');
                    control.removeAttribute('data-ajax-validation-field');
                    if (control.id === 'keyword-entry') {
                        control.setAttribute('aria-invalid', 'false');
                    } else {
                        control.removeAttribute('aria-invalid');
                    }
                });
                proposalForm.querySelectorAll('.ajax-validation-feedback').forEach((feedback) => feedback.remove());
                proposalForm.querySelectorAll('.invalid-feedback').forEach((feedback) => {
                    const original = validationFeedbackOriginals.get(feedback);
                    if (!original) return;
                    feedback.innerHTML = original.html;
                    feedback.className = original.className;
                    validationFeedbackOriginals.delete(feedback);
                });
                clearMemberValidation('dosen');
                clearMemberValidation('mhs');
            };

            const displayValidationErrors = (errors) => {
                const memberErrors = { dosen: [], mhs: [] };
                let firstErrorElement = null;

                Object.entries(errors).forEach(([fieldName, messages]) => {
                    const message = (Array.isArray(messages) ? messages : [messages]).join(' ');
                    if (fieldName === 'anggota_dosen' || fieldName.startsWith('anggota_dosen.')) {
                        memberErrors.dosen.push(message);
                        return;
                    }
                    if (fieldName === 'anggota_mhs' || fieldName.startsWith('anggota_mhs.')) {
                        memberErrors.mhs.push(message);
                        return;
                    }

                    const control = getVisibleFieldControl(fieldName);
                    if (!control) return;

                    control.classList.add('is-invalid');
                    control.setAttribute('aria-invalid', 'true');
                    control.dataset.ajaxValidationField = 'true';
                    const wrapper = control.closest('.mb-3') || control.closest('.col-md-6') || control.parentElement;
                    let feedback = wrapper.querySelector('.invalid-feedback');

                    if (!feedback) {
                        feedback = document.createElement('div');
                        feedback.className = 'invalid-feedback d-block ajax-validation-feedback';
                        wrapper.appendChild(feedback);
                    } else if (!validationFeedbackOriginals.has(feedback)) {
                        validationFeedbackOriginals.set(feedback, {
                            html: feedback.innerHTML,
                            className: feedback.className,
                        });
                    }

                    feedback.textContent = message;
                    feedback.classList.add('d-block');
                    firstErrorElement ||= control;
                });

                ['dosen', 'mhs'].forEach((group) => {
                    if (!memberErrors[group].length) return;

                    const feedback = document.getElementById(`validation-anggota-${group}`);
                    feedback.textContent = [...new Set(memberErrors[group])].join(' ');
                    feedback.classList.add('d-block');
                    feedback.tabIndex = -1;
                    firstErrorElement ||= feedback;
                });

                return firstErrorElement;
            };

            proposalForm.addEventListener('input', (event) => {
                const control = event.target;
                const fieldName = control.id === 'keyword-entry' ? 'keyword' : control.name;
                if (fieldName) clearValidationForField(fieldName);
            });
            proposalForm.addEventListener('change', (event) => {
                if (event.target.name) clearValidationForField(event.target.name);
            });

            const updateProposalFilePreview = () => {
                const file = proposalFileInput.files[0];
                if (!file) {
                    proposalFilePreview.classList.add('d-none');
                    proposalFileClientError.textContent = 'Berkas proposal wajib diunggah.';
                    proposalFileClientError.hidden = false;
                    proposalFileClientError.classList.add('d-block');
                    proposalFileInput.classList.add('is-invalid');
                    proposalFileInput.setAttribute('aria-invalid', 'true');

                    return 'Berkas proposal wajib diunggah.';
                }

                proposalFileName.textContent = file.name;
                proposalFileSize.textContent = `${(file.size / (1024 * 1024)).toLocaleString('id-ID', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                })} MB (${file.size.toLocaleString('id-ID')} byte)`;
                proposalFilePreview.classList.remove('d-none');

                let errorMessage = '';
                if (!file.name.toLowerCase().endsWith('.pdf')) {
                    errorMessage = 'Berkas proposal harus berupa PDF.';
                } else if (file.size > maximumProposalFileSize) {
                    errorMessage = 'Ukuran berkas proposal maksimal 10 MB.';
                }

                proposalFileClientError.textContent = errorMessage;
                proposalFileClientError.hidden = !errorMessage;
                proposalFileClientError.classList.toggle('d-block', Boolean(errorMessage));
                proposalFileInput.classList.toggle('is-invalid', Boolean(errorMessage));
                if (errorMessage) {
                    proposalFileInput.setAttribute('aria-invalid', 'true');
                } else {
                    proposalFileInput.removeAttribute('aria-invalid');
                }

                return errorMessage;
            };

            proposalFileInput.addEventListener('change', updateProposalFilePreview);

            proposalForm?.addEventListener('submit', async function(event) {
                event.preventDefault();
                updateSubmissionRequirementSummary();
                if (event.submitter && event.submitter !== submitButton) {
                    notifyRight('Pengiriman hanya dapat dilakukan melalui tombol Ajukan Proposal {{ $kategori }}.', 'warning');
                    return;
                }
                if (isSubmitting) return;
                const proposalFileError = updateProposalFilePreview();
                if (proposalFileError) {
                    notifyRight(proposalFileError, 'danger');
                    proposalFileInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    proposalFileInput.focus();
                    return;
                }
                if (hitungTotalRab() > budgetMaximum) {
                    notifyRight(budgetLimitErrorMessage(), 'danger');
                    document.getElementById('card-rab')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
                if (!mhsTbody || mhsTbody.rows.length === 0) {
                    updateStudentRequirementIndicator();
                    notifyRight('Minimal 1 anggota mahasiswa wajib ditambahkan', 'danger');
                    document.getElementById('card-anggota-mhs')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    tambahMhsButton?.focus({ preventScroll: true });
                    return;
                }
                if (!commitPendingKeyword()) {
                    keywordEntry.focus();
                    return;
                }
                updateSubmissionRequirementSummary();

                isSubmitting = true;
                const originalLabel = submitButtonText.textContent;
                submitButton.disabled = true;
                submitButtonText.textContent = 'Mengirim pengajuan...';
                submitButtonLoader.classList.remove('d-none');

                try {
                    const response = await fetch(proposalForm.action, {
                        method: 'POST',
                        body: new FormData(proposalForm),
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });
                    const payload = await response.json().catch(() => ({}));

                    if (response.ok && payload.success && payload.redirect) {
                        submissionSucceeded = true;
                        try {
                            sessionStorage.removeItem(draftKey);
                        } catch (error) {
                            // Draft sudah tidak diperlukan setelah pengajuan berhasil.
                        }
                        proposalForm.querySelectorAll('input, select, textarea, button').forEach((control) => {
                            control.disabled = true;
                        });
                        window.location.assign(payload.redirect);
                        return;
                    }

                    if (payload.errors && typeof payload.errors === 'object') {
                        clearAjaxValidationErrors();
                        const firstError = displayValidationErrors(payload.errors);
                        if (firstError) {
                            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            firstError.focus?.({ preventScroll: true });
                        } else {
                            notifyRight('Beberapa isian belum sesuai. Periksa kembali formulir.', 'danger');
                        }
                    } else {
                        const message = payload.message || `Pengajuan gagal dikirim (HTTP ${response.status}). Data formulir tetap tersedia.`;
                        notifyRight(message, 'danger');
                    }
                } catch (error) {
                    notifyRight('Gagal menghubungi server. Data formulir tetap tersedia; periksa koneksi lalu coba lagi.', 'danger');
                } finally {
                    if (!submissionSucceeded) {
                        isSubmitting = false;
                        submitButton.disabled = false;
                        submitButtonText.textContent = originalLabel;
                        submitButtonLoader.classList.add('d-none');
                    }
                }
            });

            const rabInputs = document.querySelectorAll('.rab-item');
            const totalDisplay = document.getElementById('total_anggaran_display');

            const budgetLimitErrorMessage = () =>
                `Total anggaran proposal tidak boleh melebihi pagu maksimum ${formatRupiah(budgetMaximum)}.`;

            function parseAngka(val) {
                if (!val) return 0n;
                const bersih = val.toString().replace(/[^0-9]/g, '');
                return BigInt(bersih || '0');
            }

            function formatRibuan(angka) {
                return angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            }

            function formatRupiah(angka) {
                return `Rp${formatRibuan(angka)}`;
            }

            function updateBudgetIndicator(total) {
                const exceedsBudget = total > budgetMaximum;
                budgetLimitIndicator.classList.toggle('alert-danger', exceedsBudget);
                budgetLimitIndicator.classList.toggle('alert-success', !exceedsBudget);
                budgetLimitIndicator.classList.remove('alert-info');
                budgetValidationStatus.textContent = exceedsBudget
                    ? budgetLimitErrorMessage()
                    : `Total usulan ${formatRupiah(total)} masih dalam pagu maksimum ${formatRupiah(budgetMaximum)}.`;
            }

            function hitungTotalRab() {
                let total = 0n;
                rabInputs.forEach(input => {
                    total += parseAngka(input.value);
                });
                if (totalDisplay) {
                    totalDisplay.value = formatRibuan(total);
                }
                updateBudgetIndicator(total);

                return total;
            }

            rabInputs.forEach(input => {
                input.addEventListener('input', function() {
                    const angka = parseAngka(this.value);
                    this.value = angka > 0n ? formatRibuan(angka) : '';
                    hitungTotalRab();
                });
            });
            hitungTotalRab();

            const kotaInput = document.getElementById('kota_pengesahan');
            const kotaCounter = document.getElementById('kota_pengesahan-counter');
            if (kotaInput && kotaCounter) {
                const updateKotaCounter = () => {
                    kotaCounter.textContent = `${kotaInput.value.length}/20`;
                };
                kotaInput.addEventListener('input', updateKotaCounter);
                updateKotaCounter();
            }

            async function bindCheckButton(btnId, inputId, namaId, endpoint, paramKey, msgKosong, msgGagal) {
                const btn = document.getElementById(btnId);
                const input = document.getElementById(inputId);
                const namaTarget = document.getElementById(namaId);
                if (!btn || !input || !namaTarget) return;

                btn.type = 'button';

                input.addEventListener('keydown', function(event) {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        btn.click();
                    }
                });

                btn.addEventListener('click', async function(event) {
                    event.preventDefault();
                    event.stopPropagation();

                    const nilai = input.value.trim();
                    if (!nilai) {
                        notifyRight(msgKosong, 'danger');
                        input.focus();
                        return;
                    }

                    const labelAwal = btn.textContent;
                    btn.disabled = true;
                    btn.textContent = 'Mengecek...';

                    try {
                        const res = await fetch(`${endpoint}?${encodeURIComponent(paramKey)}=${encodeURIComponent(nilai)}`, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            },
                            credentials: 'same-origin'
                        });

                        let data = {};
                        try {
                            data = await res.json();
                        } catch (e) {
                            data = {};
                        }

                        if (res.ok && data.nama) {
                            namaTarget.value = data.nama;
                            notifyRight(`Data ditemukan: ${data.nama}`, 'success');
                        } else {
                            notifyRight(data.message || `${msgGagal} (status ${res.status})`, 'danger');
                        }
                    } catch (err) {
                        notifyRight('Gagal menghubungi server saat mengecek data. Isian formulir tetap tersedia.', 'danger');
                    } finally {
                        btn.disabled = false;
                        btn.textContent = labelAwal;
                    }
                });
            }

            bindCheckButton(
                'btnCheckNIDN',
                'nidn_input',
                'nama_dosen_form',
                '/dosen/pengajuan/check-dosen',
                'id',
                'Masukkan NIP terlebih dahulu.',
                'Data dosen tidak ditemukan.'
            );

            bindCheckButton(
                'btnCheckNPM',
                'npm_input',
                'nama_mhs_form',
                '/dosen/pengajuan/check-mahasiswa',
                'id',
                'Masukkan NPM terlebih dahulu.',
                'Data mahasiswa tidak ditemukan.'
            );

            const dosenTbody = document.getElementById('tabelAnggotaDosen');
            const mhsTbody = document.getElementById('tabelAnggotaMhs');
            const peranDosenInput = document.getElementById('peran_dosen_form');
            const peranMhsInput = document.getElementById('peran_mhs_form');
            const studentRequirementIndicator = document.getElementById('student-requirement-indicator');

            const updateStudentRequirementIndicator = () => {
                if (!studentRequirementIndicator || !mhsTbody) return;

                const hasStudent = mhsTbody.rows.length > 0;
                studentRequirementIndicator.classList.toggle('alert-success', hasStudent);
                studentRequirementIndicator.classList.toggle('alert-warning', !hasStudent);
                studentRequirementIndicator.textContent = hasStudent
                    ? `Syarat anggota mahasiswa terpenuhi (${mhsTbody.rows.length}/1 atau lebih).`
                    : 'Syarat anggota mahasiswa belum terpenuhi (0/1). Minimal 1 anggota mahasiswa wajib ditambahkan.';
            };

            const metadataRequiredFields = [
                'tahun_pelaksanaan',
                'skala_pelaksanaan',
                'skema_id',
                'kategori',
                'judul',
                'jenis_kegiatan_id',
                'abstrak',
                'keyword',
                'periode_kegiatan',
                'bidang_fokus',
                'rumpun_ilmu',
                'nama_institusi_mitra',
                'alamat_mitra',
                'kota_pengesahan',
                'mengetahui_jabatan',
                'mengetahui_nama',
                'mengetahui_nip',
                'menyetujui_jabatan',
                'menyetujui_nama',
                'menyetujui_nip',
            ];

            const setRequirementStatus = (elementId, isComplete) => {
                const badge = document.getElementById(elementId);
                if (!badge) return;
                badge.textContent = isComplete ? 'Terisi' : 'Perlu dilengkapi';
                badge.classList.toggle('bg-success', isComplete);
                badge.classList.toggle('bg-secondary', !isComplete);
            };

            const updateSubmissionRequirementSummary = () => {
                const fieldsComplete = metadataRequiredFields.every((fieldName) => {
                    const field = Array.from(proposalForm.elements).find((element) => element.name === fieldName);
                    return field && field.value.trim() !== '' && field.checkValidity();
                });
                const staffComplete = Boolean(dosenTbody && dosenTbody.rows.length > 0)
                    && Array.from(dosenTbody?.rows || []).every((row) =>
                        ['nidn', 'nama', 'fakultas_dosen', 'prodi_dosen', 'peran'].every((fieldName) => {
                            const field = row.querySelector(`input[name$="[${fieldName}]"]`);
                            return field && field.value.trim() !== '';
                        })
                    );
                const metadataComplete = fieldsComplete && staffComplete;

                const budgetFields = ['honor', 'biaya_inovasi', 'perjalanan_transportasi', 'luaran']
                    .map((fieldId) => document.getElementById(fieldId));
                const budgetComplete = budgetFields.every((field) => field && field.value.trim() !== '')
                    && budgetFields.reduce((total, field) => total + parseAngka(field.value), 0n) <= budgetMaximum;

                const studentIds = Array.from(mhsTbody?.querySelectorAll('input[name$="[npm]"]') || [])
                    .map((field) => field.value.trim());
                const studentsComplete = studentIds.length > 0
                    && studentIds.every((npm) => /^\d{10}$/.test(npm))
                    && new Set(studentIds).size === studentIds.length;

                const proposalFile = proposalFileInput.files[0];
                const pdfComplete = Boolean(proposalFile)
                    && proposalFile.name.toLowerCase().endsWith('.pdf')
                    && proposalFile.size > 0
                    && proposalFile.size <= maximumProposalFileSize;

                setRequirementStatus('requirement-metadata-status', metadataComplete);
                setRequirementStatus('requirement-budget-status', budgetComplete);
                setRequirementStatus('requirement-student-status', studentsComplete);
                setRequirementStatus('requirement-pdf-status', pdfComplete);

                const completedCount = [metadataComplete, budgetComplete, studentsComplete, pdfComplete]
                    .filter(Boolean).length;
                const summaryStatus = document.getElementById('submission-summary-status');
                if (summaryStatus) {
                    summaryStatus.textContent = completedCount === 4
                        ? 'Semua syarat formulir terisi. Server akan memverifikasi NPM dan isi PDF; setelah pengajuan diterima, proposal masuk ke verifikasi administrasi dan data terkunci.'
                        : `${completedCount}/4 syarat formulir terisi. Lengkapi semua syarat sebelum mengajukan proposal.`;
                }
            };

            proposalForm.addEventListener('input', updateSubmissionRequirementSummary);
            proposalForm.addEventListener('change', updateSubmissionRequirementSummary);
            const requirementObserver = new MutationObserver(updateSubmissionRequirementSummary);
            [dosenTbody, mhsTbody].forEach((tbody) => {
                if (tbody) requirementObserver.observe(tbody, { childList: true });
            });

            const updateMemberRows = (tbody, rolePrefix) => {
                if (!tbody) return;

                Array.from(tbody.rows).forEach((row, index) => {
                    const rowNumber = row.querySelector('.row-number');
                    if (rowNumber) rowNumber.textContent = index + 1;

                    const role = `${rolePrefix} ${index + 1}`;
                    const roleText = row.querySelector('.role-text');
                    if (roleText) roleText.textContent = role;

                    row.querySelectorAll('input[type="hidden"]').forEach((input) => {
                        input.name = input.name.replace(/\[\d+\]/, `[${index}]`);
                        if (input.name.endsWith('[peran]')) input.value = role;
                    });
                });
            };

            const updateMemberRoleInputs = () => {
                if (peranDosenInput) {
                    peranDosenInput.value = `Anggota Pengusul ${dosenTbody.rows.length + 1}`;
                }
                if (peranMhsInput) {
                    peranMhsInput.value = `Anggota Mahasiswa ${mhsTbody.rows.length + 1}`;
                }
            };

            updateMemberRows(dosenTbody, 'Anggota Pengusul');
            updateMemberRows(mhsTbody, 'Anggota Mahasiswa');
            updateMemberRoleInputs();
            updateStudentRequirementIndicator();
            updateSubmissionRequirementSummary();

            document.addEventListener('click', function(event) {
                const removeButton = event.target.closest?.('.remove-row');
                if (!removeButton) return;

                const row = removeButton.closest('tr');
                const tbody = row?.closest('tbody');
                if (!row || !tbody || !['tabelAnggotaDosen', 'tabelAnggotaMhs'].includes(tbody.id)) return;

                if (tbody.id === 'tabelAnggotaMhs' && tbody.rows.length <= 1) {
                    notifyRight('Minimal 1 anggota mahasiswa wajib ditambahkan. Tambahkan anggota lain sebelum menghapus anggota terakhir.', 'warning');
                    return;
                }

                row.remove();
                updateMemberRows(tbody, tbody.id === 'tabelAnggotaDosen' ? 'Anggota Pengusul' : 'Anggota Mahasiswa');
                updateMemberRoleInputs();
                clearMemberValidation(tbody.id === 'tabelAnggotaDosen' ? 'dosen' : 'mhs');
                updateStudentRequirementIndicator();
            });

            const fakultasDosen = document.getElementById('fakultas_dosen_form');
            const prodiDosen = document.getElementById('prodi_dosen_form');
            const tambahDosenButton = document.getElementById('btnTambahDosen');
            const nidnInput = document.getElementById('nidn_input');
            const namaDosenInput = document.getElementById('nama_dosen_form');

            if (fakultasDosen && prodiDosen) {
                fakultasDosen.addEventListener('change', function() {
                    const selectedOption = this.options[this.selectedIndex];
                    const prodis = JSON.parse(selectedOption.dataset.prodis || '[]');

                    prodiDosen.replaceChildren();

                    if (prodis.length === 0) {
                        prodiDosen.add(new Option('-- Tidak ada program studi --', ''));
                        prodiDosen.disabled = true;
                        return;
                    }

                    if (prodis.length > 1) {
                        prodiDosen.add(new Option('-- Pilih Program Studi --', ''));
                    }

                    prodis.forEach((prodi) => {
                        prodiDosen.add(new Option(prodi.nama, prodi.nama));
                    });

                    prodiDosen.disabled = false;
                });
            }

            if (dosenTbody && tambahDosenButton && nidnInput && namaDosenInput && fakultasDosen && prodiDosen && peranDosenInput) {
                const nextDosenIndex = () => {
                    let highestIndex = -1;

                    dosenTbody.querySelectorAll('input[name^="anggota_dosen["]').forEach((input) => {
                        const match = input.name.match(/^anggota_dosen\[(\d+)\]/);
                        if (match) {
                            highestIndex = Math.max(highestIndex, Number(match[1]));
                        }
                    });

                    return highestIndex + 1;
                };

                tambahDosenButton.addEventListener('click', function() {
                    const nidn = nidnInput.value.trim();
                    const nama = namaDosenInput.value.trim();
                    const fakultas = fakultasDosen.value;
                    const prodi = prodiDosen.value;

                    if (!nidn || !nama || !fakultas || !prodi) {
                        notifyRight('Periksa identitas dosen dan pilih fakultas serta program studi.', 'danger');
                        return;
                    }

                    const existingNidn = Array.from(dosenTbody.querySelectorAll('input[name$="[nidn]"]'))
                        .some((input) => input.value === nidn);
                    if (existingNidn) {
                        notifyRight('Dosen tersebut sudah ditambahkan.', 'warning');
                        return;
                    }

                    const index = nextDosenIndex();
                    const peran = peranDosenInput.value.trim();
                    const row = dosenTbody.insertRow();
                    const numberCell = row.insertCell();
                    numberCell.className = 'text-center row-number';
                    numberCell.textContent = dosenTbody.rows.length;

                    const identityCell = row.insertCell();
                    const nameElement = document.createElement('strong');
                    nameElement.textContent = nama;
                    const nidnElement = document.createElement('small');
                    nidnElement.textContent = nidn;
                    identityCell.append(nameElement, document.createElement('br'), nidnElement);

                    [
                        ['nidn', nidn],
                        ['nama', nama],
                        ['fakultas_dosen', fakultas],
                        ['prodi_dosen', prodi],
                        ['peran', peran],
                    ].forEach(([field, value]) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = `anggota_dosen[${index}][${field}]`;
                        input.value = value;
                        identityCell.appendChild(input);
                    });

                    row.insertCell().textContent = fakultas;
                    row.insertCell().textContent = prodi;
                    const roleCell = row.insertCell();
                    const roleText = document.createElement('div');
                    roleText.className = 'role-text';
                    roleText.textContent = peran;
                    roleCell.appendChild(roleText);

                    const actionCell = row.insertCell();
                    actionCell.className = 'text-center';
                    const removeButton = document.createElement('button');
                    removeButton.type = 'button';
                    removeButton.className = 'btn btn-danger btn-sm remove-row';
                    removeButton.textContent = 'Hapus';
                    actionCell.appendChild(removeButton);
                    updateMemberRows(dosenTbody, 'Anggota Pengusul');
                    updateMemberRoleInputs();
                    clearMemberValidation('dosen');

                    nidnInput.value = '';
                    namaDosenInput.value = '';
                    nidnInput.focus();
                });
            }

            const tambahMhsButton = document.getElementById('btnTambahMhs');
            const npmInput = document.getElementById('npm_input');
            const namaMhsInput = document.getElementById('nama_mhs_form');
            const prodiMhs = document.getElementById('prodi_mhs_form');

            if (mhsTbody && tambahMhsButton && npmInput && namaMhsInput && prodiMhs && peranMhsInput) {
                const nextMhsIndex = () => {
                    let highestIndex = -1;

                    mhsTbody.querySelectorAll('input[name^="anggota_mhs["]').forEach((input) => {
                        const match = input.name.match(/^anggota_mhs\[(\d+)\]/);
                        if (match) {
                            highestIndex = Math.max(highestIndex, Number(match[1]));
                        }
                    });

                    return highestIndex + 1;
                };

                tambahMhsButton.addEventListener('click', function() {
                    const npm = npmInput.value.trim();
                    const nama = namaMhsInput.value.trim();
                    const prodi = prodiMhs.value;
                    const peran = peranMhsInput.value.trim();

                    if (!npm || !nama || !prodi || !peran) {
                        notifyRight('Periksa identitas mahasiswa dan pilih program studi.', 'danger');
                        return;
                    }

                    const existingNpm = Array.from(mhsTbody.querySelectorAll('input[name$="[npm]"]'))
                        .some((input) => input.value === npm);
                    if (existingNpm) {
                        notifyRight('Mahasiswa tersebut sudah ditambahkan.', 'warning');
                        return;
                    }

                    const index = nextMhsIndex();
                    const row = mhsTbody.insertRow();
                    const numberCell = row.insertCell();
                    numberCell.className = 'text-center row-number';
                    numberCell.textContent = mhsTbody.rows.length;

                    const identityCell = row.insertCell();
                    const nameElement = document.createElement('strong');
                    nameElement.textContent = nama;
                    const npmElement = document.createElement('small');
                    npmElement.textContent = npm;
                    identityCell.append(nameElement, document.createElement('br'), npmElement);

                    [
                        ['npm', npm],
                        ['nama', nama],
                        ['prodi', prodi],
                        ['peran', peran],
                    ].forEach(([field, value]) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = `anggota_mhs[${index}][${field}]`;
                        input.value = value;
                        identityCell.appendChild(input);
                    });

                    row.insertCell().textContent = prodi;
                    const roleCell = row.insertCell();
                    const roleText = document.createElement('div');
                    roleText.className = 'role-text';
                    roleText.textContent = peran;
                    roleCell.appendChild(roleText);

                    const actionCell = row.insertCell();
                    actionCell.className = 'text-center';
                    const removeButton = document.createElement('button');
                    removeButton.type = 'button';
                    removeButton.className = 'btn btn-danger btn-sm remove-row';
                    removeButton.textContent = 'Hapus';
                    actionCell.appendChild(removeButton);
                    updateMemberRows(mhsTbody, 'Anggota Mahasiswa');
                    updateMemberRoleInputs();
                    clearMemberValidation('mhs');
                    updateStudentRequirementIndicator();

                    npmInput.value = '';
                    namaMhsInput.value = '';
                    npmInput.focus();
                });
            }
        });
    </script>
    <script>
        (function () {
            const tbody = document.getElementById('tabelAnggotaNonDosen');
            const button = document.getElementById('btnTambahNonDosen');
            const namaInput = document.getElementById('non_dosen_nama');
            const instansiInput = document.getElementById('non_dosen_instansi');
            const peranInput = document.getElementById('non_dosen_peran');
            if (!tbody || !button || !namaInput || !instansiInput || !peranInput) return;

            const renumber = () => {
                Array.from(tbody.rows).forEach((row, index) => {
                    const cell = row.querySelector('.row-number');
                    if (cell) cell.textContent = index + 1;
                });
            };

            button.addEventListener('click', () => {
                const nama = namaInput.value.trim();
                const instansi = instansiInput.value.trim();
                const peran = peranInput.value.trim();
                if (!nama || !instansi || !peran) {
                    if (typeof window.notifyRight === 'function') {
                        window.notifyRight('Nama, instansi, dan peran anggota non-dosen wajib diisi.', 'danger');
                    }
                    return;
                }

                let nextIndex = 0;
                tbody.querySelectorAll('input[name^="anggota_non_dosen["]').forEach((input) => {
                    const match = input.name.match(/^anggota_non_dosen\[(\d+)\]/);
                    if (match) nextIndex = Math.max(nextIndex, Number(match[1]) + 1);
                });

                const row = tbody.insertRow();
                const numberCell = row.insertCell();
                numberCell.className = 'text-center row-number';
                numberCell.textContent = tbody.rows.length;

                [
                    ['nama', nama],
                    ['instansi', instansi],
                    ['peran', peran],
                    ['jenis', 'non_dosen'],
                ].forEach(([field, value]) => {
                    const cell = row.insertCell();
                    cell.textContent = value;
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = `anggota_non_dosen[${nextIndex}][${field}]`;
                    hidden.value = value;
                    cell.appendChild(hidden);
                });

                const actionCell = row.insertCell();
                actionCell.className = 'text-center';
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'btn btn-danger btn-sm remove-non-dosen-row';
                remove.textContent = 'Hapus';
                actionCell.appendChild(remove);

                namaInput.value = '';
                instansiInput.value = '';
                peranInput.value = '';
                namaInput.focus();
            });

            tbody.addEventListener('click', (event) => {
                const remove = event.target.closest('.remove-non-dosen-row');
                if (!remove) return;
                remove.closest('tr')?.remove();
                renumber();
            });
        })();
    </script>
@endsection