<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->date('tanggal_buka')->nullable();
            $table->date('tanggal_tutup')->nullable();
            $table->index(
                ['kategori', 'is_published', 'tanggal_buka', 'tanggal_tutup'],
                'announcements_active_period_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex('announcements_active_period_index');
            $table->dropColumn(['tanggal_buka', 'tanggal_tutup']);
        });
    }
};
