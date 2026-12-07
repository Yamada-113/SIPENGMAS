@extends('layouts.app')

@section('title', 'Pemeriksaan Administrasi Proposal')

@section('content')
    @php
        $savedChecklist = $proposal->verificationChecklist?->checklist_items ?? [];
        $isAdmin = auth()->user()->role === 'Admin';
        $detailRoute = $isAdmin ? 'admin.rekapitulasi.detail' : 'wakil_dekan3.validasi.detail';
        $savedResult = $proposal->verificationChecklist?->hasil;
    @endphp

    <div class="container pb-5">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Pemeriksaan Administrasi Proposal</h1>
            <p class="text-muted mb-0">Periksa kelengkapan administrasi sebelum memberi hasil.</p>
        </div>

        <div id="verification-alert" class="alert d-none" role="alert" aria-live="polite"></div>

        <form id="administrative-verification-form" novalidate
            data-endpoint="{{ route('wakil_dekan3.administrative_verification.store', $proposal) }}">
            @csrf
            @method('PATCH')
            <div class="row g-4">
                <div class="col-lg-8">
                    <section class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h2 class="h6 text-primary fw-bold mb-0">
                                <i class="bi bi-info-circle me-2"></i>Identitas Usulan
                            </h2>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <div class="small text-muted fw-semibold">Judul</div>
                                    <div class="fw-semibold">{{ $proposal->identitas?->judul ?? '-' }}</div>
                                </div>
                                <div class="col-md-4">
                                    <div class="small text-muted fw-semibold">Status</div>
                                    <span class="badge rounded-pill bg-info text-dark">
                                        {{ $proposal->status_label }}
                                    </span>
                                </div>
                                <div class="col-md-8">
                                    <div class="small text-muted fw-semibold">Skema</div>
                                    <div>{{ $proposal->skemaRef?->nama ?? '-' }}</div>
                                </div>
                                <div class="col-md-4">
                                    <div class="small text-muted fw-semibold">Tahun</div>
                                    <div>{{ $proposal->tahun_pelaksanaan }}</div>
                                </div>
                                <div class="col-12">
                                    <div class="small text-muted fw-semibold">Pengusul</div>
                                    <div>{{ $proposal->user?->name ?? '-' }}</div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h2 class="h6 text-primary fw-bold mb-0">
                                <i class="bi bi-list-check me-2"></i>Checklist Pemeriksaan Administrasi
                            </h2>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3" style="width: 48px">No</th>
                                        <th>Item pemeriksaan</th>
                                        <th class="text-center" style="min-width: 230px">Hasil pemeriksaan</th>
                                        <th class="text-center" style="width: 100px">Dokumen</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($checklistItems as $key => $label)
                                        <tr>
                                            <td class="ps-3 text-muted">{{ $loop->iteration }}</td>
                                            <td class="fw-medium">{{ $label }}</td>
                                            <td>
                                                <div class="d-flex justify-content-center gap-3">
                                                    @foreach (['sesuai' => 'Sesuai', 'tidak_sesuai' => 'Tidak sesuai'] as $value => $optionLabel)
                                                        <label class="form-check d-inline-flex align-items-center gap-1 mb-0">
                                                            <input class="form-check-input mt-0" type="radio"
                                                                name="checklist_items[{{ $key }}]"
                                                                value="{{ $value }}"
                                                                aria-label="{{ $label }}: {{ $optionLabel }}"
                                                                {{ ($savedChecklist[$key] ?? null) === $value ? 'checked' : '' }}
                                                                required>
                                                            <span class="small text-nowrap">{{ $optionLabel }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <a href="{{ route($detailRoute, $proposal->id) }}"
                                                    class="btn btn-sm btn-outline-primary" target="_blank"
                                                    rel="noopener">
                                                    Lihat
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <div class="col-lg-4">
                    <section class="card border-0 shadow-sm mb-4 verification-result-card">
                        <div class="card-header bg-white py-3">
                            <h2 class="h6 text-primary fw-bold mb-0">
                                <i class="bi bi-clipboard-check me-2"></i>Hasil Pemeriksaan
                            </h2>
                        </div>
                        <div class="card-body">
                            <p class="small text-muted mb-3">
                                Tentukan hasil pemeriksaan administrasi proposal ini.
                            </p>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="hasil" id="hasil-lulus"
                                    value="lulus" {{ $savedResult === 'lulus' ? 'checked' : '' }} required>
                                <label class="form-check-label" for="hasil-lulus">Lulus</label>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="hasil" id="hasil-revisi"
                                    value="revisi" {{ $savedResult === 'revisi' ? 'checked' : '' }} required>
                                <label class="form-check-label" for="hasil-revisi">Tidak Lulus (Revisi)</label>
                            </div>

                            <div id="revision-note-group" class="mb-3 {{ $savedResult === 'revisi' ? '' : 'd-none' }}">
                                <label for="catatan_revisi" class="form-label small fw-semibold">
                                    Catatan alasan revisi <span class="text-danger">*</span>
                                </label>
                                <textarea class="form-control" id="catatan_revisi" name="catatan_revisi" rows="4"
                                    maxlength="5000"
                                    placeholder="Jelaskan dokumen atau bagian yang perlu diperbaiki.">{{ $proposal->verificationChecklist?->catatan_revisi }}</textarea>
                                <div class="form-text">Wajib diisi untuk hasil Tidak Lulus (Revisi).</div>
                            </div>

                            <button id="save-verification" class="btn btn-success w-100 fw-semibold" type="submit">
                                <i class="bi bi-save me-1"></i>Simpan Hasil
                            </button>
                            <a href="{{ route('dashboard') }}" class="btn btn-outline-primary w-100 mt-2">Batal</a>

                            @if ($proposal->verificationChecklist)
                                <div class="small text-muted border-top mt-3 pt-3">
                                    Terakhir disimpan
                                    {{ $proposal->verificationChecklist->updated_at?->format('d/m/Y H:i') }}
                                </div>
                            @endif
                        </div>
                    </section>

                    <section class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h2 class="h6 text-primary fw-bold mb-0">
                                <i class="bi bi-people me-2"></i>Tim Pelaksana
                            </h2>
                        </div>
                        <div class="list-group list-group-flush">
                            @foreach ($team as $member)
                                <div class="list-group-item d-flex align-items-center gap-3 py-3">
                                    <span class="rounded-circle bg-primary-subtle text-primary fw-bold d-inline-flex
                                        align-items-center justify-content-center flex-shrink-0"
                                        style="width: 36px; height: 36px">
                                        {{ mb_strtoupper(mb_substr($member->nama ?? 'A', 0, 1)) }}
                                    </span>
                                    <span class="min-w-0">
                                        <span class="d-block fw-semibold text-truncate">{{ $member->nama ?? '-' }}</span>
                                        <span class="small text-muted">{{ $member->peran ?? 'Anggota' }}</span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </section>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('administrative-verification-form');
            const resultInputs = form.querySelectorAll('input[name="hasil"]');
            const noteGroup = document.getElementById('revision-note-group');
            const noteInput = document.getElementById('catatan_revisi');
            const alertBox = document.getElementById('verification-alert');
            const saveButton = document.getElementById('save-verification');

            function updateRevisionNote() {
                const isRevision = form.querySelector('input[name="hasil"]:checked')?.value === 'revisi';
                noteGroup.classList.toggle('d-none', !isRevision);
                noteInput.required = isRevision;
            }

            function showMessage(message, type) {
                alertBox.className = `alert alert-${type}`;
                alertBox.textContent = message;
                alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            resultInputs.forEach((input) => input.addEventListener('change', updateRevisionNote));
            updateRevisionNote();

            form.addEventListener('submit', async function (event) {
                event.preventDefault();
                alertBox.classList.add('d-none');

                const checklistItems = {};
                let firstIncompleteItem = null;
                @foreach ($checklistItems as $key => $label)
                    checklistItems[@json($key)] = form.querySelector('input[name="checklist_items[{{ $key }}]"]:checked')?.value;
                    if (!checklistItems[@json($key)] && !firstIncompleteItem) {
                        firstIncompleteItem = {
                            input: form.querySelector('input[name="checklist_items[{{ $key }}]"]'),
                            label: @json($label),
                        };
                    }
                @endforeach

                if (firstIncompleteItem) {
                    showMessage(`Pilih hasil pemeriksaan untuk item ${firstIncompleteItem.label}.`, 'warning');
                    firstIncompleteItem.input.focus();
                    return;
                }

                const selectedResult = form.querySelector('input[name="hasil"]:checked')?.value;
                if (!selectedResult) {
                    showMessage('Pilih hasil pemeriksaan administrasi.', 'warning');
                    form.querySelector('input[name="hasil"]').focus();
                    return;
                }

                if (selectedResult === 'revisi' && !noteInput.value.trim()) {
                    showMessage('Catatan alasan revisi wajib diisi untuk hasil Tidak Lulus (Revisi).', 'warning');
                    noteInput.focus();
                    return;
                }

                if (noteInput.value.length > 5000) {
                    showMessage('Catatan alasan revisi maksimal 5000 karakter.', 'warning');
                    noteInput.focus();
                    return;
                }

                const payload = {
                    checklist_items: checklistItems,
                    hasil: selectedResult,
                    catatan_revisi: noteInput.value,
                };
                const originalButton = saveButton.innerHTML;
                saveButton.disabled = true;
                saveButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Menyimpan...';

                try {
                    const response = await fetch(form.dataset.endpoint, {
                        method: 'PATCH',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify(payload),
                    });
                    let result;
                    try {
                        result = await response.json();
                    } catch {
                        throw new Error('Server memberikan balasan yang tidak dapat dibaca. Silakan coba kembali.');
                    }

                    if (!response.ok) {
                        const errors = Object.values(result.errors || {}).flat();
                        const statusMessages = {
                            401: 'Sesi Anda berakhir. Silakan masuk kembali.',
                            403: 'Anda tidak memiliki izin untuk memeriksa proposal ini.',
                            419: 'Sesi Anda berakhir. Muat ulang halaman, lalu coba kembali.',
                            422: 'Periksa kembali kelengkapan hasil pemeriksaan.',
                        };
                        throw new Error(errors.join(' ') || statusMessages[response.status] || 'Hasil pemeriksaan gagal disimpan. Silakan coba kembali.');
                    }

                    showMessage(result.message, 'success');
                    if (result.data.hasil === 'lulus') {
                        noteInput.value = '';
                        updateRevisionNote();
                    }
                } catch (error) {
                    const message = error instanceof TypeError
                        ? 'Tidak dapat terhubung ke server. Periksa koneksi Anda, lalu coba kembali.'
                        : error.message || 'Terjadi kesalahan saat menyimpan hasil pemeriksaan.';
                    showMessage(message, 'danger');
                } finally {
                    saveButton.disabled = false;
                    saveButton.innerHTML = originalButton;
                }
            });
        });
    </script>
@endpush

@push('styles')
    <style>
        .verification-result-card {
            background-color: #eff5ff;
        }

        .verification-result-card .card-header {
            background-color: transparent !important;
        }
    </style>
@endpush
