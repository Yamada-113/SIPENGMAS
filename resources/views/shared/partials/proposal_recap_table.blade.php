@php
    $showStatus = $showStatus ?? false;
    $detailRoute = $detailRoute ?? null;
    $showReason = $showReason ?? false;
    $defaultEmpty = $showReason ? 'Belum ada proposal tidak didanai' : 'Belum ada proposal didanai';
    $columnCount = 6 + ($showStatus ? 1 : 0) + ($detailRoute ? 1 : 0) + ($showReason ? 1 : 0);
@endphp

<div class="table-responsive">
    <table class="table align-middle mb-0 table-hover">
        <caption class="visually-hidden">Rekap proposal {{ $showReason ? 'tidak didanai' : 'didanai' }}</caption>
        <thead class="table-light">
            <tr>
                <th scope="col" class="text-center">No.</th>
                <th scope="col">Judul Proposal</th>
                <th scope="col">Ketua</th>
                <th scope="col">Skema</th>
                <th scope="col" class="text-end">Anggaran</th>
                <th scope="col" class="text-center">{{ $showReason ? 'Tahun Pengajuan' : 'Tahun' }}</th>
                @if ($showReason)
                    <th scope="col">Alasan Penolakan</th>
                @endif
                @if ($showStatus)
                    <th scope="col" class="text-center">Status</th>
                @endif
                @if ($detailRoute)
                    <th scope="col" class="text-center">Detail</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $index => $proposal)
                <tr>
                    <td class="text-center text-muted">{{ $items->firstItem() + $index }}</td>
                    <td class="fw-semibold text-break">{{ $proposal->identitas?->judul ?? '-' }}</td>
                    <td class="text-break">{{ $proposal->user?->name ?? '-' }}</td>
                    <td class="text-break">
                        <div>{{ $proposal->skemaRef?->nama ?? $proposal->skema_label }}</div>
                        @if ($proposal->skemaRef && $proposal->skema_label !== $proposal->skemaRef->nama)
                            <div class="small text-muted">{{ $proposal->skema_label }}</div>
                        @endif
                    </td>
                    <td class="text-end text-nowrap fw-semibold text-success">
                        Rp {{ number_format((int) $proposal->total_dana, 0, ',', '.') }}
                    </td>
                    <td class="text-center">{{ $proposal->tahun_pelaksanaan ?? '-' }}</td>
                    @if ($showReason)
                        <td class="text-break">{{ trim((string) $proposal->catatan_keputusan) ?: '-' }}</td>
                    @endif
                    @if ($showStatus)
                        <td class="text-center">
                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                {{ $proposal->status_label }}
                            </span>
                        </td>
                    @endif
                    @if ($detailRoute)
                        <td class="text-center">
                            <a href="{{ route($detailRoute, $proposal->id) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $columnCount }}" class="text-center text-muted py-5">
                        {{ $emptyMessage ?? $defaultEmpty }}
                        @if ($emptyMessage && $emptyMessage !== $defaultEmpty)
                            <div class="small mt-1">{{ $defaultEmpty }}</div>
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
