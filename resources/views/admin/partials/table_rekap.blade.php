@if ($items->isEmpty())
    <div class="d-flex flex-column align-items-center justify-content-center py-5">
        <img src="{{ asset('images/empty.png') }}" alt="Kosong" style="width: 150px; opacity: 0.5">
        <h6 class="text-muted mt-3">{{ request()->filled('dosen_id') ? 'Belum ada data untuk dosen ini' : (request()->filled('acuan_akreditasi') ? 'Belum ada data' : 'Tidak ada proposal dalam kategori ini.') }}</h6>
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
                    <th class="py-3 text-secondary">@include('shared.partials.sort_link', ['column' => 'skema', 'label' => 'Skema & Skala', 'tab' => $type])</th>
                    <th class="text-center py-3 text-secondary">@include('shared.partials.sort_link', ['column' => 'tahun', 'label' => 'Tahun', 'tab' => $type])</th>

                    @if ($type == 'ditolak')
                        <th class="py-3 text-secondary">Alasan Penolakan</th>
                    @else
                        <th class="text-center py-3 text-secondary">@include('shared.partials.sort_link', ['column' => 'anggaran', 'label' => 'Dana', 'tab' => $type])</th>
                        <th class="text-center py-3 text-secondary">Status</th>
                    @endif

                    <th class="text-center py-3 text-secondary">Detail</th>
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
                                <span class="ms-1">{{ $prop->user->name ?? '-' }}</span>
                            </div>
                            <span class="badge {{ ($prop->kategori ?? 'Pengabdian') === 'Penelitian' ? 'bg-primary' : 'bg-success' }} mt-2">
                                {{ $prop->kategori ?? 'Pengabdian' }}
                            </span>
                        </td>

                        {{-- MENGGUNAKAN ACCESSOR MODEL --}}
                        <td class="py-3 text-muted small fw-bold">
                            {{ $prop->skema_label }}
                        </td>

                        <td class="text-center py-3 fw-bold">{{ $prop->tahun_pelaksanaan }}</td>

                        @if ($type == 'ditolak')
                            <td class="py-3 small text-danger text-truncate" style="max-width: 250px;">
                                {{ $prop->catatan_keputusan ?: ($prop->masukan_reviewer ?: ($prop->feedback ?: '-')) }}
                            </td>
                        @else
                            <td class="text-center py-3 fw-bold text-success font-monospace">
                                @if ($prop->dana_disetujui !== null)
                                    Rp {{ number_format((float) $prop->dana_disetujui, 0, ',', '.') }}
                                @else
                                    Rp {{ number_format($prop->total_dana, 0, ',', '.') }}
                                @endif
                            </td>
                            <td class="text-center py-3">
                                @php
                                    $statusLabel = $prop->status_label;
                                    if ((int) $prop->status_progress === 1) {
                                        $statusLabel = match ($prop->verificationChecklist?->hasil) {
                                            'lulus' => 'Menunggu Penetapan Status Seleksi',
                                            'revisi' => 'Perlu Revisi Administrasi',
                                            default => $statusLabel,
                                        };
                                    }
                                @endphp
                                <span class="badge bg-{{ $prop->status_color }} rounded-pill px-3">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                        @endif

                        <td class="text-center py-3">
                            <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
                                <a href="{{ route('admin.rekapitulasi.detail', $prop->id) }}"
                                    class="btn btn-sm btn-outline-primary rounded-pill px-3 shadow-sm">
                                    Detail
                                </a>
                            </div>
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
