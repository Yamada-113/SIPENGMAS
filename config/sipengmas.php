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
    | Butir Checklist Evaluasi Kegiatan
    |--------------------------------------------------------------------------
    |
    | Daftar butir evaluasi yang diisi penanggung jawab. Kunci dipakai sebagai
    | kunci penyimpanan, sedangkan nilainya adalah label yang tampil di UI.
    | Ubah daftar ini bila butir evaluasi berubah tanpa mengubah struktur DB.
    |
    */
    'evaluation_checklist_items' => [
        'kesesuaian_pelaksanaan' => 'Kesesuaian pelaksanaan dengan proposal',
        'kelengkapan_luaran' => 'Kelengkapan luaran kegiatan',
        'kesesuaian_anggaran' => 'Kesesuaian penggunaan anggaran',
        'kelengkapan_dokumentasi' => 'Kelengkapan dokumentasi kegiatan',
        'manfaat_sasaran' => 'Manfaat bagi sasaran/mitra',
    ],
];
