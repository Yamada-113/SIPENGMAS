<div class="row mb-4" id="call-for-proposal-section">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom-0 pt-3 pb-2">
                <h6 class="fw-bold mb-0 text-secondary text-uppercase" style="letter-spacing: 0.5px;">
                    <i class="bi bi-megaphone me-2"></i>Call for Proposal Terpusat
                </h6>
            </div>
            <div id="call-for-proposal-alert" class="alert d-none mx-3 mb-3" role="alert"></div>
            <div id="call-for-proposal-list" class="list-group list-group-flush">
                <div class="list-group-item text-center text-muted py-4">Memuat pengumuman...</div>
            </div>
            <div class="card-footer bg-light d-flex justify-content-between align-items-center py-2">
                <small class="text-muted" id="call-for-proposal-pagination">Memuat daftar...</small>
                <div class="d-flex gap-2">
                    <button type="button" id="call-for-proposal-prev" class="btn btn-sm btn-outline-secondary" disabled>
                        Sebelumnya
                    </button>
                    <button type="button" id="call-for-proposal-next" class="btn btn-sm btn-outline-secondary" disabled>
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
            const endpoint = @json(route('api.announcements.index'));
            const list = document.getElementById('call-for-proposal-list');
            const alertBox = document.getElementById('call-for-proposal-alert');
            const pagination = document.getElementById('call-for-proposal-pagination');
            const previousButton = document.getElementById('call-for-proposal-prev');
            const nextButton = document.getElementById('call-for-proposal-next');
            let currentPage = 1;
            let lastPage = 1;

            const renderAnnouncements = (announcements) => {
                list.replaceChildren();

                if (announcements.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'list-group-item text-center text-muted py-4';
                    empty.textContent = 'Belum ada pengumuman call for proposal yang terbit.';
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
                    details.append(title, content);

                    const download = document.createElement('a');
                    download.href = announcement.attachment_url;
                    download.className = 'btn btn-sm btn-outline-danger text-nowrap';
                    download.innerHTML = '<i class="bi bi-file-earmark-pdf me-1"></i>Unduh Panduan PDF';

                    item.append(details, download);
                    list.appendChild(item);
                });
            };

            const loadAnnouncements = async (page = 1) => {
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
                }
            };

            previousButton.addEventListener('click', () => loadAnnouncements(currentPage - 1));
            nextButton.addEventListener('click', () => loadAnnouncements(currentPage + 1));
            loadAnnouncements();
        });
    </script>
@endpush
