<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Batas Waktu Pengumpulan Laporan Kemajuan
    |--------------------------------------------------------------------------
    |
    | Jumlah hari setelah tanggal kontrak (atau tanggal keputusan pendanaan
    | bila kontrak belum tersedia) sebelum laporan kemajuan dianggap terlambat.
    |
    */
    'progress_report_due_days' => (int) env('PROGRESS_REPORT_DUE_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Hari Pengingat Tenggat (H-7, H-3, H-1)
    |--------------------------------------------------------------------------
    |
    | Daftar jarak hari sebelum tenggat saat command pengingat mengirim
    | notifikasi. Pisahkan dengan koma pada environment.
    |
    */
    'deadline_reminder_days' => array_map(
        fn (string $day): int => (int) trim($day),
        array_filter(explode(',', (string) env('DEADLINE_REMINDER_DAYS', '7,3,1')), fn (string $day): bool => trim($day) !== '')
    ),
];
