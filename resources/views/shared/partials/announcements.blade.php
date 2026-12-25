@php
    $callId = 'call-for-proposal-' . strtolower($kategori);
    $callEndpoint = route('api.announcements.index', [
        'kategori' => $kategori,
        'aktif' => 1,
    ]);
@endphp

<div class="row mb-4" id="{{ $callId }}-section">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom-0 pt-3 pb-2">
                <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center gap-2">
                    <h6 class="fw-bold mb-0 text-secondary text-uppercase" style="letter-spacing: 0.5px;">
                        <i class="bi bi-megaphone me-2"></i>Call {{ $kategori }}
                    </h6>
                    @isset($moreUrl)
                        <a href="{{ $moreUrl }}" class="btn btn-sm btn-outline-success text-nowrap">
                            Lihat semua Call {{ $kategori }}
                        </a>
                    @endisset
                </div>
            </div>
            <div id="{{ $callId }}-alert" class="alert d-none mx-3 mb-3" role="alert"></div>
            <div id="{{ $callId }}-list" class="list-group list-group-flush">
                <div class="list-group-item text-center text-muted py-4">Memuat pengumuman...</div>
            </div>
            <div class="card-footer bg-light d-flex flex-column flex-sm-row justify-content-sm-between align-items-start align-items-sm-center gap-2 py-2">
                <small class="text-muted" id="{{ $callId }}-pagination">Memuat daftar...</small>
                <div class="d-flex gap-2">
                    <button type="button" id="{{ $callId }}-prev" class="btn btn-sm btn-outline-secondary" disabled>
                        Sebelumnya
                    </button>
                    <button type="button" id="{{ $callId }}-next" class="btn btn-sm btn-outline-secondary" disabled>
                        Berikutnya
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const endpoint = @json($callEndpoint);
            const applicationUrl = @json(route('dosen.pengajuan.skema', ['kategori' => $kategori]));
            const callId = @json($callId);
            const tabId = @json($kategori === 'Penelitian' ? 'penelitian-tab' : 'pengabdian-tab');
            const list = document.getElementById(`${callId}-list`);
            const alertBox = document.getElementById(`${callId}-alert`);
            const pagination = document.getElementById(`${callId}-pagination`);
            const previousButton = document.getElementById(`${callId}-prev`);
            const nextButton = document.getElementById(`${callId}-next`);
            let currentPage = 1;
            let lastPage = 1;
            let hasLoaded = false;
            let isLoading = false;

            const formatDate = (date) => new Intl.DateTimeFormat('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            }).format(new Date(`${date}T00:00:00`));

            const renderAnnouncements = (announcements) => {
                list.replaceChildren();

                if (announcements.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'list-group-item text-center text-muted py-4';
                    empty.textContent = @json('Belum ada pengumuman Call ' . $kategori . ' yang terbit.');
                    list.appendChild(empty);
                    return;
                }

                announcements.forEach((announcement) => {
                    const item = document.createElement('div');
                    item.className = 'list-group-item d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 px-4 py-3';

                    const details = document.createElement('div');
                    const title = document.createElement('h6');
                    title.className = 'fw-bold mb-1 text-dark';
                    title.textContent = announcement.title;
                    const content = document.createElement('p');
                    content.className = 'mb-0 text-muted';
                    content.style.whiteSpace = 'pre-line';
                    content.textContent = announcement.content;
                    const deadline = document.createElement('p');
                    deadline.className = 'mb-0 mt-2 small fw-semibold text-danger';
                    deadline.textContent = `Batas waktu pendaftaran: ${formatDate(announcement.tanggal_tutup)}`;
                    details.append(title, content, deadline);

                    if (announcement.tenggat_pengajuan) {
                        const proposalDeadline = document.createElement('p');
                        proposalDeadline.className = 'mb-0 mt-1 small fw-semibold text-success';
                        proposalDeadline.textContent = `Tenggat pengajuan proposal: ${formatDate(announcement.tenggat_pengajuan)}`;
                        details.append(proposalDeadline);
                    }

                    const download = document.createElement('a');
                    download.href = announcement.attachment_url;
                    download.className = 'btn btn-sm btn-outline-danger text-nowrap';
                    download.innerHTML = '<i class="bi bi-file-earmark-pdf me-1"></i>Unduh Panduan PDF';

                    const apply = document.createElement('a');
                    apply.href = applicationUrl;
                    apply.className = 'btn btn-sm btn-success text-nowrap';
                    apply.textContent = 'Ajukan Proposal';

                    const actions = document.createElement('div');
                    actions.className = 'd-flex flex-column flex-sm-row gap-2';
                    actions.append(download, apply);

                    item.append(details, actions);
                    list.appendChild(item);
                });
            };

            const loadAnnouncements = async (page = 1) => {
                if (isLoading) return;
                isLoading = true;
                alertBox.classList.add('d-none');
                const url = new URL(endpoint, window.location.origin);
                url.searchParams.set('page', page);
                url.searchParams.set('per_page', 20);

                try {
                    const response = await fetch(url, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        throw new Error(`Pengumuman tidak dapat dimuat (HTTP ${response.status}).`);
                    }

                    const payload = await response.json();
                    currentPage = payload.current_page || 1;
                    lastPage = payload.last_page || 1;
                    hasLoaded = true;
                    renderAnnouncements(Array.isArray(payload.data) ? payload.data : []);
                    pagination.textContent = `Halaman ${currentPage} dari ${lastPage} · Total ${payload.total || 0} pengumuman`;
                    previousButton.disabled = currentPage <= 1;
                    nextButton.disabled = currentPage >= lastPage;
                } catch (error) {
                    console.error(error);
                    list.replaceChildren();
                    alertBox.textContent = error.message || 'Pengumuman tidak dapat dimuat.';
                    alertBox.className = 'alert alert-danger mx-3 mb-3';
                    pagination.textContent = 'Daftar tidak tersedia.';
                    previousButton.disabled = true;
                    nextButton.disabled = true;
                } finally {
                    isLoading = false;
                }
            };

            const moduleTab = document.getElementById(tabId);
            if (moduleTab) {
                moduleTab.addEventListener('shown.bs.tab', () => {
                    if (!hasLoaded && !isLoading) loadAnnouncements();
                });
            }

            previousButton.addEventListener('click', () => loadAnnouncements(currentPage - 1));
            nextButton.addEventListener('click', () => loadAnnouncements(currentPage + 1));
            if (@json($isActive)) loadAnnouncements();
        });
    </script>
@endpush
