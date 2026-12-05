<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('proposal_core_biaya', 'bahan_habis_pakai')) {
            Schema::table('proposal_core_biaya', function (Blueprint $table) {
                $table->unsignedBigInteger('bahan_habis_pakai')->default(0)->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('proposal_core_biaya', 'bahan_habis_pakai')) {
            Schema::table('proposal_core_biaya', function (Blueprint $table) {
                $table->unsignedBigInteger('bahan_habis_pakai')->nullable(false)->change();
            });
        }
    }
};
