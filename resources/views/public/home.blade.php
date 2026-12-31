<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SIPENGMAS - Panduan Penggunaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7f6; color: #24332f; }
        .hero { background: #378a75; color: white; }
        .guide-card { min-width: 0; }
        .guide-card li, .guide-card p, .guide-card a { overflow-wrap: anywhere; }
        .guide-downloads { min-height: 3rem; }
        @media (max-width: 575.98px) {
            .hero { padding: 1.5rem !important; }
            .hero h1 { font-size: 1.6rem; }
        }
    </style>
</head>
<body>
    <header class="hero py-5">
        <div class="container">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                <div>
                    <p class="text-uppercase small fw-semibold mb-2">Sistem Penelitian dan Pengabdian</p>
                    <h1 class="fw-bold mb-2">Selamat datang di SIPENGMAS</h1>
                    <p class="mb-0">Panduan singkat penggunaan sistem sesuai peran Anda.</p>
                </div>
                <a href="{{ route('login') }}" class="btn btn-light fw-semibold align-self-start align-self-sm-center">Masuk</a>
            </div>
        </div>
    </header>

    <main class="container py-5">
        <section aria-labelledby="guide-heading">
            <div class="mb-4">
                <h2 id="guide-heading" class="h3 fw-bold">Panduan</h2>
                <p class="text-secondary mb-0">Pilih panduan sesuai peran untuk memahami alur utama SIPENGMAS.</p>
            </div>

            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <article class="card guide-card h-100 shadow-sm border-0">
                        <div class="card-body p-4">
                            <h3 class="h5 fw-bold">Pengusul</h3>
                            <ol class="ps-3 mb-4">
                                <li class="mb-2">Masuk menggunakan akun pengusul.</li>
                                <li class="mb-2">Pilih call yang masih dibuka, lalu pilih skema proposal.</li>
                                <li class="mb-2">Lengkapi data, anggota tim, anggaran, dan berkas proposal.</li>
                                <li>Ajukan proposal dan pantau status serta catatan perbaikan di dashboard.</li>
                            </ol>
                            <div class="guide-downloads border-top pt-3">
                                <div class="small fw-semibold mb-1">Panduan dokumen</div>
                                <div id="guides-pengusul" class="small text-secondary">Panduan belum tersedia.</div>
                            </div>
                        </div>
                    </article>
                </div>
                <div class="col-12 col-md-4">
                    <article class="card guide-card h-100 shadow-sm border-0">
                        <div class="card-body p-4">
                            <h3 class="h5 fw-bold">Admin</h3>
                            <ol class="ps-3 mb-4">
                                <li class="mb-2">Masuk ke dashboard Admin untuk mengelola data sistem.</li>
                                <li class="mb-2">Buat atau perbarui call, periode pendaftaran, dan tenggat proposal.</li>
                                <li class="mb-2">Kelola role beserta hak akses dan periksa proposal yang masuk.</li>
                                <li>Lihat rekap proposal didanai untuk memantau anggaran.</li>
                            </ol>
                            <div class="guide-downloads border-top pt-3">
                                <div class="small fw-semibold mb-1">Panduan dokumen</div>
                                <div id="guides-admin" class="small text-secondary">Panduan belum tersedia.</div>
                            </div>
                        </div>
                    </article>
                </div>
                <div class="col-12 col-md-4">
                    <article class="card guide-card h-100 shadow-sm border-0">
                        <div class="card-body p-4">
                            <h3 class="h5 fw-bold">Wakil Dekan</h3>
                            <ol class="ps-3 mb-4">
                                <li class="mb-2">Masuk menggunakan akun Wakil Dekan.</li>
                                <li class="mb-2">Buka daftar proposal untuk memeriksa detail dan kelengkapan usulan.</li>
                                <li class="mb-2">Berikan keputusan atau tindak lanjut melalui halaman validasi.</li>
                                <li>Lihat rekap proposal didanai beserta total anggaran.</li>
                            </ol>
                            <div class="guide-downloads border-top pt-3">
                                <div class="small fw-semibold mb-1">Panduan dokumen</div>
                                <div id="guides-wakil-dekan" class="small text-secondary">Panduan belum tersedia.</div>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </section>
        <section aria-labelledby="template-heading" class="mt-5">
            <div class="mb-4">
                <h2 id="template-heading" class="h3 fw-bold">Templat Dokumen</h2>
                <p class="text-secondary mb-0">Unduh templat untuk menyusun proposal dan laporan.</p>
            </div>
            <div id="template-alert" class="alert alert-warning small d-none" role="alert"></div>
            <div class="row g-3">
                @foreach (['proposal' => 'Proposal', 'kemajuan' => 'Laporan Kemajuan', 'akhir' => 'Laporan Akhir'] as $key => $label)
                    <div class="col-12 col-md-4">
                        <article class="card guide-card h-100 shadow-sm border-0">
                            <div class="card-body p-4">
                                <h3 class="h5 fw-bold">{{ $label }}</h3>
                                <div data-template="{{ $key }}" class="small text-secondary">Memuat templat...</div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const targets = {
                pengusul: document.getElementById('guides-pengusul'),
                admin: document.getElementById('guides-admin'),
                'wakil dekan': document.getElementById('guides-wakil-dekan'),
            };

            try {
                const response = await fetch(@json(route('api.panduan.index')), {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) throw new Error(`Panduan gagal dimuat (HTTP ${response.status}).`);
                const payload = await response.json();
                if (!Array.isArray(payload.data)) throw new Error('Format data panduan tidak sesuai.');

                const matchingGuides = Object.fromEntries(Object.keys(targets).map((role) => [role, []]));
                payload.data.forEach((guide) => {
                    const title = String(guide.title || guide.judul || '').toLocaleLowerCase('id');
                    const role = Object.keys(targets).find((name) => title.includes(name));
                    if (role) matchingGuides[role].push(guide);
                });

                Object.entries(targets).forEach(([role, target]) => {
                    target.replaceChildren();
                    const guides = matchingGuides[role];
                    if (guides.length === 0) {
                        target.textContent = 'Panduan belum tersedia.';
                        return;
                    }

                    guides.forEach((guide) => {
                        const link = document.createElement('a');
                        link.href = guide.download_url || guide.file_url;
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                        link.className = 'd-block mb-1';
                        link.textContent = guide.title || guide.judul || 'Unduh panduan';
                        target.appendChild(link);
                    });
                });
            } catch (error) {
                console.error(error);
                Object.values(targets).forEach((target) => {
                    target.textContent = 'Panduan belum tersedia.';
                });
            }
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const targets = document.querySelectorAll('[data-template]');
            const alertBox = document.getElementById('template-alert');
            const unavailable = 'Templat belum tersedia.';

            // Unduh lewat fetch supaya berkas yang hilang tampil sebagai pesan, bukan halaman galat.
            const download = async (template, button) => {
                alertBox.classList.add('d-none');
                button.disabled = true;
                try {
                    const response = await fetch(template.download_url);
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(await response.blob());
                    link.download = template.filename;
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
                } catch (error) {
                    console.error(error);
                    alertBox.textContent = `Templat "${template.filename}" tidak tersedia.`;
                    alertBox.classList.remove('d-none');
                }
                button.disabled = false;
            };

            // Jenis templat ditentukan dari nama berkas.
            const typeOf = (template) => {
                const name = template.filename.toLowerCase();
                return ['kemajuan', 'akhir', 'proposal'].find((key) => name.includes(key));
            };

            try {
                const response = await fetch(@json(route('api.templates.index')), {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                const { data } = await response.json();

                targets.forEach((target) => {
                    const templates = data.filter((item) => typeOf(item) === target.dataset.template);
                    if (templates.length === 0) {
                        target.textContent = unavailable;
                        return;
                    }
                    target.replaceChildren(...templates.map((template) => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'btn btn-outline-success btn-sm d-block w-100 text-start text-break mb-2';
                        button.textContent = `Unduh ${template.filename}`;
                        button.addEventListener('click', () => download(template, button));
                        return button;
                    }));
                });
            } catch (error) {
                console.error(error);
                targets.forEach((target) => { target.textContent = unavailable; });
            }
        });
    </script>
</body>
</html>
