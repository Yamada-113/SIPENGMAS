<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('proposal_core_biaya', 'lain_lain')) {
            Schema::table('proposal_core_biaya', function (Blueprint $table) {
                $table->unsignedBigInteger('lain_lain')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('proposal_core_biaya', 'lain_lain')) {
            Schema::table('proposal_core_biaya', function (Blueprint $table) {
                $table->dropColumn('lain_lain');
            });
        }
    }
};
