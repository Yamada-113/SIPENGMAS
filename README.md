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
| A-06 Akses penanggung jawab | Menambah kolom `penanggung_jawab_id` pada tabel `proposal` dan membuat tabel `proposal_penanggung_jawab_histories` |
| I-01 Pengesahan dialihkan ke Wakil Dekan | Menambah kolom keputusan pada tabel `proposal` dan kolom routing pada tabel `proposal_core_pengesahan` |
| Verifikasi administrasi | Membuat tabel `verification_checklists` |
| Pengumuman | Membuat tabel `announcements` |
| Pengiriman proposal | Menambah kolom `submitted_at` pada tabel `proposal` |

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

### Tabel `proposal_penanggung_jawab_histories`
Riwayat penunjukan dan pergantian penanggung jawab proposal.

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
| penanggung_jawab_id | bigint | Penanggung jawab proposal saat ini |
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

## Aturan Validasi
- `verification_checklists.proposal_id` unik: satu proposal hanya punya satu hasil verifikasi.
- `verification_checklists.hasil` maksimal 20 karakter.
- `verification_checklists.catatan_revisi` boleh kosong.
- `verification_checklists.verified_by` wajib diisi dan akun verifikator tidak bisa dihapus selama masih tercatat di checklist.
- `announcements.title`, `content`, dan `attachment_path` wajib diisi. Pengumuman baru berstatus draft (`is_published = false`).
- `proposal_penanggung_jawab_histories.new_user_name` dan `assigned_by_name` wajib diisi.
- `proposal.status_keputusan` maksimal 20 karakter. Semua kolom keputusan dan routing pengesahan boleh kosong sampai proposal diputuskan.
- Hanya proposal berstatus Didanai yang dialihkan ke antrean pengesahan Wakil Dekan. Proposal Tidak Didanai tidak masuk antrean.

## Akun uji
| Role | Email | Password |
| --- | --- | --- |
| Admin | admin | admin |
| Pengusul | - | - |
| Penanggung jawab | - | - |

Akun ini hanya untuk lingkungan uji.

## Menjalankan uji
`php artisan test` (jika sudah ada tes)