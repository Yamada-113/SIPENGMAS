<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposal_core_pengesahan', function (Blueprint $table) {
            $table->string('status_pengesahan', 50)->nullable();
            $table->string('pengesah_role', 50)->nullable();
            $table->string('jalur_pengesahan', 50)->nullable();
            $table->timestamp('dialihkan_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('proposal_core_pengesahan', function (Blueprint $table) {
            $table->dropColumn([
                'status_pengesahan',
                'pengesah_role',
                'jalur_pengesahan',
                'dialihkan_pada',
            ]);
        });
    }
};
