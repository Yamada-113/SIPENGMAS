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
];
