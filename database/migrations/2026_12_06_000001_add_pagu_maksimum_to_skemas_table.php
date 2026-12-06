<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skemas', function (Blueprint $table) {
            $table->unsignedBigInteger('pagu_maksimum')->default(10000000);
        });
    }

    public function down(): void
    {
        Schema::table('skemas', function (Blueprint $table) {
            $table->dropColumn('pagu_maksimum');
        });
    }
};
