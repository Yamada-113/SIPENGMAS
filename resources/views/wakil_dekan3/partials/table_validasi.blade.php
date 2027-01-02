@if ($items->isEmpty())
    <div class="d-flex flex-column align-items-center justify-content-center py-5">
        <img src="{{ asset('images/empty.png') }}" alt="Kosong" style="width: 150px; opacity: 0.5">
        <h6 class="text-muted mt-3">{{ request()->filled('dosen_id') ? 'Belum ada data untuk dosen ini' : (request()->filled('acuan_akreditasi') ? 'Belum ada data' : 'Tidak ada proposal pada tab ini.') }}</h6>
    </div>
@else
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="bg-light">
                <tr>
                    <th class="ps-4 py-3 text-secondary" style="width: 50px;">No</th>
                    <th class="py-3 text-secondary">
                        @include('shared.partials.sort_link', ['column' => 'judul', 'label' => 'Judul', 'tab' => $type]) /
                        @include('shared.partials.sort_link', ['column' => 'ketua', 'label' => 'Pengusul', 'tab' => $type])
                    </th>
                    <th class="py-3 text-secondary">
                        @include('shared.partials.sort_link', ['column' => 'skema', 'label' => 'Skema', 'tab' => $type]) /
                        @include('shared.partials.sort_link', ['column' => 'tahun', 'label' => 'Tahun', 'tab' => $type])
                    </th>
                    <th class="text-end py-3 text-secondary pe-4">@include('shared.partials.sort_link', ['column' => 'anggaran', 'label' => 'Pengajuan Dana', 'tab' => $type])</th>

                    @if ($type == 'menunggu')
                        <th class="text-center py-3 text-secondary" style="width: 280px;">Aksi</th>
                    @else
                        <th class="text-center py-3 text-secondary">Status Proposal</th>
                    @endif

                    @if ($type == 'ditolak')
                        <th class="py-3 text-secondary">Alasan Penolakan</th>
                    @endif

                    <th class="text-center py-3 text-secondary" style="width: 100px;">Detail</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $index => $prop)
                    <tr class="border-bottom">
                        <td class="ps-4 py-3 text-muted">{{ $items->firstItem() + $index }}</td>

                        <td class="py-3" style="max-width: 350px;">
                            <span class="fw-bold text-dark d-block text-truncate"
                                title="{{ $prop->identitas->judul ?? '' }}">
                                {{ $prop->identitas->judul ?? 'Tanpa Judul' }}
                            </span>
                            <div class="small text-muted mt-1 d-flex align-items-center">
                                <i class="bi bi-person-circle me-1"></i>
                                <span class="ms-1">{{ $prop->user->name ?? 'Pengusul' }}</span>
                            </div>
                            <span class="badge {{ ($prop->kategori ?? 'Pengabdian') === 'Penelitian' ? 'bg-primary' : 'bg-success' }} mt-2">
                                {{ $prop->kategori ?? 'Pengabdian' }}
                            </span>
                        </td>

                        <td class="py-3">
                            <span class="d-block text-dark fw-bold small">{{ $prop->skemaRef->nama ?? '-' }}</span>
                            <span class="text-muted small">Tahun: {{ $prop->tahun_pelaksanaan }}</span>
                        </td>

                        <td class="text-end py-3 pe-4 fw-bold text-success font-monospace">
                            {{ number_format($prop->total_dana, 0, ',', '.') }}
                        </td>

                        @if ($type == 'menunggu')
                            <td class="text-center py-3">
                                <div class="d-flex justify-content-center gap-2">
                                    <a href="{{ route('wakil_dekan3.administrative_verification.page', $prop) }}"
                                        class="btn btn-sm btn-outline-primary rounded-pill px-3 shadow-sm fw-bold">
                                        Checklist
                                    </a>

                                    <button class="btn btn-sm btn-success rounded-pill px-3 shadow-sm fw-bold"
                                        data-bs-toggle="modal" data-bs-target="#modalSetuju{{ $prop->id }}"
                                        @if ($prop->verificationChecklist?->hasil !== 'lulus')
                                            disabled title="Selesaikan pemeriksaan administrasi terlebih dahulu"
                                        @endif>
                                        Terima
                                    </button>

                                    <button class="btn btn-sm btn-danger rounded-pill px-3 shadow-sm fw-bold"
                                        data-bs-toggle="modal" data-bs-target="#modalTolak{{ $prop->id }}">
                                        Tolak
                                    </button>
                                </div>
                            </td>
                        @else
                            <td class="text-center py-3">
                                <span
                                    class="badge bg-{{ $prop->status_color }} rounded-pill px-3 border border-{{ $prop->status_color }} bg-opacity-10 text-{{ $prop->status_color }}">
                                    {{ $prop->status_label }}
                                </span>
                            </td>
                        @endif

                        @if ($type == 'ditolak')
                            <td class="py-3 small text-danger text-break" style="max-width: 250px;">
                                {{ $prop->catatan_keputusan ?: ($prop->masukan_reviewer ?: ($prop->feedback ?: '-')) }}
                            </td>
                        @endif

                        <td class="text-center py-3">
                            <a href="{{ route('wakil_dekan3.validasi.detail', $prop->id) }}"
                                class="btn btn-sm btn-outline-primary rounded-pill px-3 shadow-sm fw-bold">
                                Detail
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-3 px-3">
        {{ $items->links('pagination::bootstrap-5') }}
    </div>
@endif
