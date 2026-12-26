<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('panduan', function (Blueprint $table) {
            $table->boolean('is_published')->default(true)->after('file');
            $table->boolean('is_active')->default(true)->after('is_published');
        });
    }

    public function down(): void
    {
        Schema::table('panduan', function (Blueprint $table) {
            $table->dropColumn(['is_published', 'is_active']);
        });
    }
};
