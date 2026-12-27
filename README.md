<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

# SIPENGMAS – Sistem Penelitian dan Pengabdian FTI

Tim INOVIX. Aplikasi web Laravel untuk pengelolaan proposal penelitian dan pengabdian.

## Kebutuhan
- PHP [versi, lihat composer.json] dan Composer
- Laravel Herd (atau server PHP lain)
- Basis data [MySQL/PostgreSQL/SQLite, sesuaikan]

## Cara menjalankan
1. Clone repositori dan masuk ke foldernya:
   `https://github.com/Yamada-113/SIPENGMAS.git`
2. Pasang dependensi: `composer install`
3. Salin konfigurasi: `cp .env.example .env`
4. Buat kunci aplikasi: `php artisan key:generate`
5. Atur koneksi basis data di `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
6. Jalankan migration (lihat bagian di bawah).
7. Buka aplikasi di Herd: `http://sipengmas-main.test`

## Migration
Jalankan semua migration: `php artisan migrate`

Migration yang ditambahkan di Sprint 1:
| Fitur | Perubahan skema |
| --- | --- |
| A-08 Pengisian profil pengusul | Menambah kolom profil (nama, NIP, jabatan, Google Scholar ID) pada tabel user |
| B-01 Pengamanan login | Menambah kolom penghitung gagal login dan penguncian akun pada tabel user |

Migration yang ditambahkan di Sprint 3:
| Fitur | Perubahan skema |
| --- | --- |
| A-06 Akses penanggung jawab | Menambah kolom `penanggung_jawab_id` pada tabel `proposal` dan membuat tabel `proposal_penanggung_jawab_histories` (keduanya dihapus pada pembaruan pasca Sprint 4) |
| I-01 Pengesahan dialihkan ke Wakil Dekan | Menambah kolom keputusan pada tabel `proposal` dan kolom routing pada tabel `proposal_core_pengesahan` |
| Verifikasi administrasi | Membuat tabel `verification_checklists` |
| Pengumuman | Membuat tabel `announcements` |
| Pengiriman proposal | Menambah kolom `submitted_at` pada tabel `proposal` |

Migration yang ditambahkan di Sprint 4:
| Fitur | Perubahan skema |
| --- | --- |
| Kategori proposal dan kontrak | Menambah kolom `kategori` pada tabel `proposal` dan membuat tabel `contracts` |
| Indeks kategori dan status | Menambah indeks pada tabel `proposal` dan `proposal_lampiran` |
| I-02 Penanda tangan Wakil Dekan | Menambah kolom `jalur` pada tabel `users` |
| Laporan kemajuan | Membuat tabel `progress_reports` |
| Dokumentasi kegiatan | Membuat tabel `activity_documents` |
| Video kegiatan | Menambah kolom `video_url` pada tabel `proposal` |
| Media massa | Membuat tabel `media_links` |
| Evaluasi | Membuat tabel `evaluation_checklists` (dihapus pada pembaruan pasca Sprint 4) |
| Surat tugas | Membuat tabel `assignment_letters` |
| Luaran | Membuat tabel `outputs` |
| Kegiatan selesai | Menambah kolom `activity_completed_at` pada tabel `proposal` |
| Tenggat laporan | Membuat tabel `deadlines` |
| Berkas proposal | Menambah kolom metadata berkas pada tabel `proposal` |
| Periode pengumuman | Menambah kolom `kategori`, `tanggal_buka`, dan `tanggal_tutup` pada tabel `announcements` |

Migration pembaruan pasca Sprint 4:
| Fitur | Perubahan skema |
| --- | --- |
| Penghapusan fitur Penanggung Jawab | Menghapus tabel `evaluation_checklists` dan `proposal_penanggung_jawab_histories`, serta kolom `proposal.penanggung_jawab_id` |
| Penggabungan jalur Penelitian & Pengabdian | Mengubah akun `Wakil Dekan Penelitian` dan `proposal_core_pengesahan.pengesah_role` menjadi `Wakil Dekan 3` |
| G-01 Tenggat pengajuan proposal per call | Menambah kolom `announcement_id` pada tabel `deadlines` dan mengubah kunci unik menjadi `('type', 'announcement_id')` |

Akses halaman `/pemantauan-laporan-kegiatan` dan API `/api/rekap-laporan-kegiatan` diberikan kepada `Admin` dan `Wakil Dekan 3`.
Total anggaran proposal Didanai / disetujui-selesai tampil pada `/admin/statistik/proposal_didanai` (Admin) dan `/wakil_dekan3/statistik/proposal_disetujui` (Wakil Dekan 3).

## Rekap Proposal (Batch 1A)

Endpoint rekap proposal hanya dapat diakses oleh `Admin` dan `Wakil Dekan` (termasuk akun dengan role lama `Wakil Dekan 3`); role lain dan pengusul biasa ditolak `403`.

| Endpoint | Keterangan |
| --- | --- |
| `GET /api/rekap-proposal` | Rekap gabungan; parameter `status` opsional (`didanai` default atau `tidak_didanai`) |
| `GET /api/rekap-proposal/didanai` | Rekap proposal berstatus `Didanai` (alias: `/api/rekap-proposal-didanai`) |
| `GET /api/rekap-proposal/tidak-didanai` | Rekap proposal berstatus `Tidak Didanai` (alias: `/api/rekap-proposal-tidak-didanai`) |

Parameter query yang didukung:

| Parameter | Keterangan |
| --- | --- |
| `per_page` | Jumlah baris per halaman, bilangan bulat `1`-`100`, default `20` |
| `tahun` atau `year` | Filter tahun `tahun_pelaksanaan` (tahun penetapan/pengajuan), wajib angka 4 digit |
| `dosen_id` | Filter ketua pengusul berdasarkan ID user yang ada di basis data (alias: `dosen`, `ketua_id`, `user_id`); dapat digabung dengan filter tahun |
| `search` | Pencarian judul proposal atau nama ketua (maksimal 255 karakter) |
| `sort_by` | Kolom urutan, hanya `judul`, `ketua`, `skema`, `anggaran`, atau `tahun` (alias: `sort`, `order_by`, `sort_column`, `column`, `kolom`) |
| `sort_dir` | Arah urutan `asc` atau `desc` (alias: `sort_direction`, `sort_order`, `order_dir`, `direction`, `dir`, `order`, `arah`); default urutan `tahun` `desc` |

Kolom di luar whitelist, arah selain `asc`/`desc`, tahun bukan 4 digit, atau `dosen_id` yang tidak ada ditolak dengan `422`.

Format respons JSON (paginasi):

```json
{
  "data": [
    {
      "id": 1,
      "judul": "Judul Proposal",
      "ketua": "Nama Ketua",
      "nama_ketua": "Nama Ketua",
      "skema": "Skema Penelitian",
      "anggaran": 1500000,
      "tahun": 2026,
      "tahun_pelaksanaan": 2026,
      "status": "Didanai",
      "status_keputusan": "Didanai"
    }
  ],
  "from": 1,
  "to": 1,
  "total": 1,
  "per_page": 20,
  "last_page": 1,
  "current_page": 1,
  "prev_page_url": null,
  "next_page_url": null,
  "total_anggaran": 1500000,
  "message": null,
  "keterangan": null,
  "filters": {
    "status": "Didanai",
    "tahun": null,
    "dosen_id": null,
    "search": null,
    "sort_by": "tahun",
    "sort_dir": "desc"
  }
}
```

Untuk `tidak-didanai`, setiap baris juga memuat `alasan_penolakan` (serta alias `alasan` dan `catatan_keputusan`) dari `proposal.catatan_keputusan`; nilai kosong/null ditampilkan sebagai `-`, dan field `tahun_pengajuan` berisi tahun proposal. `total_anggaran` dihitung dari seluruh baris yang cocok dengan filter, bukan hanya halaman aktif. Keterangan data kosong: `Belum ada proposal didanai`, `Belum ada proposal tidak didanai`, `Belum ada data tahun ini` (bila filter tahun aktif), atau `Belum ada data untuk dosen ini` (bila filter dosen aktif).

Halaman rekap yang sudah ada juga menerima parameter `year`/`tahun`, `dosen_id`, dan parameter urutan yang sama:
- `/admin/statistik/proposal_didanai`, `/admin/statistik/proposal_tidak_didanai`
- `/wakil_dekan3/statistik/proposal_disetujui`, `/wakil_dekan3/statistik/proposal_tidak_didanai`

### Rekap Didanai, role, dan Panduan publik

- Halaman `/rekap/proposal-didanai` menampilkan judul, ketua, skema, anggaran, tahun, dan total seluruh anggaran untuk proposal berstatus `Didanai`. Halaman dan endpoint rekap hanya dapat diakses Admin dan Wakil Dekan.
- Admin dapat membuat role dan memilih hak akses melalui `/admin/kelola-role` atau menu **Role & Hak Akses** pada halaman customization.
- Halaman depan `/` dapat dibuka tanpa login dan berisi langkah penggunaan untuk Pengusul, Admin, dan Wakil Dekan. Dokumen panduan yang dipublikasikan akan ditautkan menurut role pada judul panduan.
- Tenggat pengajuan proposal diatur dari **Kelola Call for Proposal** pada panel Admin. Tenggat tersimpan per call dan ikut ditampilkan pada halaman call.
- Form proposal menerima anggota non-dosen secara opsional. Minimal satu anggota mahasiswa tetap wajib diisi secara terpisah.

### Menjalankan pengujian

Jalankan tes otomatis terkait fitur melalui PHPUnit:

```powershell
php vendor\phpunit\phpunit\phpunit --filter=FundedProposalRecapTest
php vendor\phpunit\phpunit\phpunit --filter=ProposalDeadlineTest
php vendor\phpunit\phpunit\phpunit --filter=PublicGuidePageTest
php vendor\phpunit\phpunit\phpunit --filter=RoleManagementTest
php vendor\phpunit\phpunit\phpunit --filter=ProposalSubmissionTest
```

Untuk uji manual, jalankan migrasi pada basis data lokal dan mulai aplikasi (`php artisan serve`; jalankan `npm run dev` di terminal lain bila Vite diperlukan). Buka alamat lokal yang ditampilkan Laravel:

1. Tanpa login, buka `/` dan pastikan ketiga panduan peran tampil. Coba lebar viewport 360 px dan 1366 px; konten harus tetap terbaca tanpa scroll horizontal.
2. Login sebagai Admin, buka **Kelola Call for Proposal**, buat atau edit call, lalu pilih tenggat. Coba tanggal kosong, sebelum hari ini, dan sebelum tanggal buka (harus ditolak); simpan tanggal valid lalu periksa tanggal pada daftar dan halaman call.
3. Dari menu customization buka **Role & Hak Akses**. Tambahkan nama role dengan beberapa hak akses, lalu pastikan muncul pada daftar. Ulangi dengan nama kosong dan duplikat (keduanya harus ditolak).
4. Ajukan proposal memakai form pengusul dengan anggota non-dosen yang memiliki nama, instansi, dan peran. Pastikan anggota terlihat pada detail proposal dan anggota mahasiswa wajib tetap dipenuhi. Coba nama/instansi kosong atau jenis non-dosen yang tidak valid untuk memastikan validasi menolak.
5. Siapkan minimal satu proposal Didanai dan satu proposal berstatus lain, lalu login sebagai Admin atau Wakil Dekan dan buka `/rekap/proposal-didanai`. Pastikan hanya proposal Didanai tampil dan total anggaran sesuai jumlah seluruh baris. Uji juga saat tidak ada proposal Didanai.
6. Login sebagai role selain Admin/Wakil Dekan lalu buka halaman rekap dan panggil `GET /api/rekap-proposal-didanai`; keduanya harus ditolak dengan HTTP `403`.

Untuk mengulang dari awal (data lokal akan terhapus): `php artisan migrate:fresh`

## Skema Tabel Baru (Sprint 3)

### Tabel `verification_checklists`
Hasil verifikasi administrasi per proposal.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | bigint | Primary key |
| proposal_id | bigint | FK ke `proposal.id`, unik (satu checklist per proposal), cascade on delete |
| checklist_items | json | Daftar butir pemeriksaan beserta hasil centangnya |
| hasil | string(20) | Hasil verifikasi |
| catatan_revisi | text, nullable | Catatan revisi dari verifikator |
| verified_by | bigint | FK ke `users.id`, restrict on delete |
| created_at, updated_at | timestamp | Waktu dibuat dan diubah |

### Tabel `proposal_penanggung_jawab_histories` (dihapus)
Riwayat penunjukan dan pergantian penanggung jawab proposal; tabel ini dihapus pada pembaruan pasca Sprint 4.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | bigint | Primary key |
| proposal_id | bigint | FK ke `proposal.id`, cascade on delete |
| previous_user_id | bigint, nullable | FK ke `users.id`, penanggung jawab sebelumnya, null on delete |
| previous_user_name | string, nullable | Nama penanggung jawab sebelumnya (salinan nama) |
| new_user_id | bigint, nullable | FK ke `users.id`, penanggung jawab baru, null on delete |
| new_user_name | string | Nama penanggung jawab baru (salinan nama) |
| assigned_by | bigint, nullable | FK ke `users.id`, pihak yang menunjuk, null on delete |
| assigned_by_name | string | Nama pihak yang menunjuk (salinan nama) |
| created_at, updated_at | timestamp | Waktu dibuat dan diubah |

Nama disimpan terpisah dari ID, jadi riwayat tetap terbaca walaupun akun pengguna dihapus.

### Tabel `announcements`
Pengumuman yang dipublikasikan ke pengguna.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | bigint | Primary key |
| title | string | Judul pengumuman |
| content | text | Isi pengumuman |
| attachment_path | string | Lokasi file lampiran |
| is_published | boolean | Status publikasi, default `false` |
| created_at, updated_at | timestamp | Waktu dibuat dan diubah |

### Kolom tambahan pada tabel `proposal`
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| submitted_at | timestamp, nullable | Waktu proposal disubmit |
| penanggung_jawab_id | bigint | Penanggung jawab proposal saat ini (dihapus pada pembaruan pasca Sprint 4) |
| status_keputusan | string(20), nullable | Status keputusan proposal (Didanai / Tidak Didanai) |
| catatan_keputusan | text, nullable | Catatan keputusan |
| keputusan_oleh | bigint, nullable | FK ke `users.id`, pihak yang memutuskan, null on delete |
| keputusan_pada | timestamp, nullable | Waktu keputusan ditetapkan |

### Kolom tambahan pada tabel `proposal_core_pengesahan`
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| status_pengesahan | string(50), nullable | Status pengesahan proposal |
| pengesah_role | string(50), nullable | Role pejabat pengesah |
| jalur_pengesahan | string(50), nullable | Jalur pengesahan sesuai jalur kegiatan |
| dialihkan_pada | timestamp, nullable | Waktu pengesahan dialihkan ke Wakil Dekan |

## Skema Tabel Baru (Sprint 4)

### Tabel `contracts`
Dokumen kontrak per proposal.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | bigint | Primary key |
| proposal_id | bigint | FK ke `proposal.id`, unik (satu kontrak per proposal), cascade on delete |
| contract_number | string(255) | Nomor kontrak |
| contract_date | date | Tanggal kontrak |
| file_path | string | Lokasi berkas kontrak |
| original_name | string | Nama berkas asli |
| file_size | bigint | Ukuran berkas dalam byte |
| mime_type | string(100) | Tipe berkas |
| uploaded_by | bigint | FK ke `users.id`, cascade on delete |
| created_at, updated_at | timestamp | Waktu dibuat dan diubah |

### Tabel `progress_reports`
Berkas laporan kemajuan per proposal.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | bigint | Primary key |
| proposal_id | bigint | FK ke `proposal.id`, cascade on delete |
| uploaded_by | bigint | FK ke `users.id`, cascade on delete |
| original_name | string | Nama berkas asli |
| file_path | string | Lokasi berkas |
| file_size | bigint | Ukuran berkas dalam byte |
| mime_type | string(100) | Tipe berkas |
| created_at, updated_at | timestamp | Waktu dibuat dan diubah |

### Tabel `activity_documents`
Berkas dokumentasi kegiatan per proposal.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | bigint | Primary key |
| proposal_id | bigint | FK ke `proposal.id`, cascade on delete |
| uploaded_by | bigint | FK ke `users.id`, cascade on delete |
| original_name | string | Nama berkas asli |
| file_path | string | Lokasi berkas |
| file_size | bigint | Ukuran berkas dalam byte |
| mime_type | string(100) | Tipe berkas |
| created_at, updated_at | timestamp | Waktu dibuat dan diubah |

### Tabel `assignment_letters`
Berkas surat tugas per proposal.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | bigint | Primary key |
| proposal_id | bigint | FK ke `proposal.id`, unik (satu surat tugas per proposal), cascade on delete |
| uploaded_by | bigint | FK ke `users.id`, cascade on delete |
| original_name | string | Nama berkas asli |
| file_path | string | Lokasi berkas |
| file_size | bigint | Ukuran berkas dalam byte |
| mime_type | string(100) | Tipe berkas |
| created_at, updated_at | timestamp | Waktu dibuat dan diubah |

### Tabel `media_links`
Tautan publikasi media massa per proposal.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | bigint | Primary key |
| proposal_id | bigint | FK ke `proposal.id`, cascade on delete |
| url | string(2048) | Tautan publikasi |
| created_at, updated_at | timestamp | Waktu dibuat dan diubah |

### Tabel `evaluation_checklists` (dihapus)
Hasil evaluasi proposal oleh evaluator; tabel ini dihapus pada pembaruan pasca Sprint 4.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | bigint | Primary key |
| proposal_id | bigint | FK ke `proposal.id`, cascade on delete |
| evaluator_id | bigint | FK ke `users.id`, restrict on delete |
| checklist_items | json | Daftar butir evaluasi beserta hasilnya |
| catatan | text, nullable | Catatan evaluator |
| created_at, updated_at | timestamp | Waktu dibuat dan diubah |

Pasangan `proposal_id` dan `evaluator_id` unik: satu evaluator hanya punya satu evaluasi per proposal.

### Tabel `outputs`
Luaran proposal (jurnal, naskah, dan paten).

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | bigint | Primary key |
| proposal_id | bigint | FK ke `proposal.id`, cascade on delete |
| uploaded_by | bigint | FK ke `users.id`, cascade on delete |
| type | string(50) | Jenis luaran, default `jurnal` |
| title | string | Judul luaran |
| journal_name | string, nullable | Nama jurnal (untuk paten berisi nomor pendaftaran) |
| status | string(50) | Status luaran |
| url_or_doi | string(2048), nullable | Tautan atau DOI luaran |
| created_at, updated_at | timestamp | Waktu dibuat dan diubah |

### Tabel `deadlines`
Tenggat laporan dan tenggat pengajuan proposal yang diatur Admin.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | bigint | Primary key |
| type | string(50) | Jenis tenggat (`laporan_kemajuan`, `laporan_akhir`, atau `proposal`), unik bersama `announcement_id` |
| announcement_id | bigint, nullable | FK ke `announcements.id`, call yang memiliki tenggat pengajuan proposal, null on delete |
| deadline_date | date | Tanggal tenggat |
| set_by | bigint, nullable | FK ke `users.id`, pihak yang mengatur, null on delete |
| created_at, updated_at | timestamp | Waktu dibuat dan diubah |

### Kolom tambahan pada tabel `proposal`
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| kategori | enum | Kategori proposal (Penelitian / Pengabdian), default `Pengabdian` |
| video_url | string(2048), nullable | Tautan video kegiatan |
| activity_completed_at | timestamp, nullable | Waktu kegiatan ditandai selesai |
| file_proposal_original_name | string, nullable | Nama asli berkas proposal |
| file_proposal_size | bigint, nullable | Ukuran berkas proposal dalam byte |
| file_proposal_mime_type | string(100), nullable | Tipe berkas proposal |

### Kolom tambahan pada tabel `users`
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| jalur | string(20), nullable | Jalur akun (tidak lagi dipakai untuk memisahkan role; bersejarah dari skema sebelumnya) |

### Kolom tambahan pada tabel `announcements`
| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| kategori | string | Kategori pengumuman (Penelitian / Pengabdian), default `Pengabdian`, berindeks |
| tanggal_buka | date, nullable | Tanggal pengumuman dibuka |
| tanggal_tutup | date, nullable | Tanggal pengumuman ditutup |

## Aturan Validasi
- `verification_checklists.proposal_id` unik: satu proposal hanya punya satu hasil verifikasi.
- `verification_checklists.hasil` maksimal 20 karakter.
- `verification_checklists.catatan_revisi` boleh kosong.
- `verification_checklists.verified_by` wajib diisi dan akun verifikator tidak bisa dihapus selama masih tercatat di checklist.
- `announcements.title`, `content`, dan `attachment_path` wajib diisi. Pengumuman baru berstatus draft (`is_published = false`).
- `proposal.status_keputusan` maksimal 20 karakter. Semua kolom keputusan dan routing pengesahan boleh kosong sampai proposal diputuskan.
- Hanya proposal berstatus Didanai yang dialihkan ke antrean pengesahan Wakil Dekan. Proposal Tidak Didanai tidak masuk antrean.
- `contracts.proposal_id` unik: satu proposal hanya punya satu kontrak. Kontrak hanya dapat diunggah pada proposal berstatus Didanai.
- `contracts.contract_number` wajib diisi dan maksimal 255 karakter. `contracts.contract_date` wajib diisi berupa tanggal.
- Berkas kontrak wajib PDF valid dan maksimal 10 MB.
- Berkas `progress_reports` wajib PDF valid dan maksimal 10 MB.
- `assignment_letters.proposal_id` unik: satu proposal hanya punya satu surat tugas. Berkasnya wajib PDF dan maksimal 5 MB.
- Berkas `activity_documents` minimal satu, berformat jpg, jpeg, png, atau pdf, dan maksimal 5 MB per berkas.
- `proposal.video_url` boleh kosong, maksimal 2048 karakter, dan harus berupa URL https.
- `media_links.url` wajib diisi, berupa URL https yang valid, maksimal 2048 karakter, dan tidak boleh duplikat. Satu kali simpan minimal 1 dan maksimal 5 tautan. Hanya untuk proposal Pengabdian yang sudah Didanai.
- `outputs` jenis jurnal: minimal 1 dan maksimal 5 data. `title`, `journal_name`, `status`, dan `url_or_doi` wajib diisi. `title` dan `journal_name` maksimal 255 karakter, `status` maksimal 100 karakter, `url_or_doi` maksimal 2048 karakter dan harus berupa URL valid atau format DOI. Hanya untuk proposal yang sudah memiliki laporan kemajuan.
- `outputs` jenis naskah: minimal 1 dan maksimal 5 data. `title` wajib diisi (maksimal 255 karakter), `status` wajib diisi (maksimal 100 karakter).
- `outputs` jenis paten: minimal 1 dan maksimal 5 data. `title` wajib diisi (maksimal 255 karakter). Nomor pendaftaran wajib diisi, maksimal 100 karakter, hanya huruf, angka, strip (-), garis miring (/), titik (.), dan spasi. `status` wajib diisi (maksimal 100 karakter).
- `deadlines(type, announcement_id)` unik. Tenggat laporan kemajuan wajib diisi dan tidak boleh sebelum hari ini. Tenggat laporan akhir wajib diisi dan tidak boleh lebih awal dari tenggat laporan kemajuan.
- Tenggat pengajuan proposal (`deadlines.type = 'proposal'`) dapat diatur per call dari field `tenggat_pengajuan` pada form/API pengumuman (`POST/PATCH /api/announcements`, khusus Admin) dan juga melalui `PUT /admin/deadlines/proposal/{announcement}` khusus Admin. Nilainya harus berformat `Y-m-d`, tidak boleh sebelum hari ini, dan tidak boleh lebih awal dari `announcements.tanggal_buka`. Non-admin ditolak 403.
- `announcements.kategori` wajib bernilai Penelitian atau Pengabdian. `tanggal_buka` dan `tanggal_tutup` wajib berformat Y-m-d, dan `tanggal_tutup` tidak boleh sebelum `tanggal_buka`. Lampiran wajib PDF dan maksimal 5 MB.
- `proposal.kategori` hanya bernilai Penelitian atau Pengabdian.
- Rekap proposal (`/api/rekap-proposal*` dan halaman statistik rekap) hanya untuk `Admin` dan `Wakil Dekan 3`. Filter `tahun`/`year` wajib 4 digit angka; filter `dosen_id` wajib ID user yang ada di basis data; urutan hanya memakai whitelist kolom `judul`, `ketua`, `skema`, `anggaran`, `tahun` dengan arah `asc`/`desc`, sedangkan input kolom/SQL tidak valid ditolak `422`.
- `users.jalur` boleh kosong dan maksimal 20 karakter.

## Akun uji
| Role | Email | Password |
| --- | --- | --- |
| Admin | admin | admin |
| Pengusul | - | - |

Akun ini hanya untuk lingkungan uji.

## Menjalankan uji
`php artisan test` (jika sudah ada tes)