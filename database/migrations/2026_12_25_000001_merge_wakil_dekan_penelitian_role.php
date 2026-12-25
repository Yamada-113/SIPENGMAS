<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Satukan jalur Penelitian dan Pengabdian di bawah role Wakil Dekan 3.
     */
    public function up(): void
    {
        DB::table('proposal_core_pengesahan')
            ->where('pengesah_role', 'Wakil Dekan Penelitian')
            ->update(['pengesah_role' => 'Wakil Dekan 3']);

        DB::table('users')
            ->where('role', 'Wakil Dekan Penelitian')
            ->update(['role' => 'Wakil Dekan 3', 'jalur' => null]);
    }

    public function down(): void
    {
        // Tidak dapat memisahkan kembali akun dan proposal yang sudah disatukan.
    }
};
