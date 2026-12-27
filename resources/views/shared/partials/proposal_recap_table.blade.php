@php
    $showStatus = $showStatus ?? false;
    $detailRoute = $detailRoute ?? null;
    $columnCount = 6 + ($showStatus ? 1 : 0) + ($detailRoute ? 1 : 0);
@endphp

<div class="table-responsive">
    <table class="table align-middle mb-0 table-hover">
        <caption class="visually-hidden">Rekap proposal didanai</caption>
        <thead class="table-light">
            <tr>
                <th scope="col" class="text-center">No.</th>
                <th scope="col">Judul Proposal</th>
                <th scope="col">Ketua</th>
                <th scope="col">Skema</th>
                <th scope="col" class="text-end">Anggaran</th>
                <th scope="col" class="text-center">Tahun</th>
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
                        {{ $emptyMessage ?? 'Belum ada proposal didanai' }}
                        @if ($emptyMessage && $emptyMessage !== 'Belum ada proposal didanai')
                            <div class="small mt-1">Belum ada proposal didanai</div>
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
