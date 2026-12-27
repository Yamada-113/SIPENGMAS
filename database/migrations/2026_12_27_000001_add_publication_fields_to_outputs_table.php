<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outputs', function (Blueprint $table) {
            $table->string('doi', 255)->nullable()->after('url_or_doi');
            $table->string('url', 2048)->nullable()->after('doi');
            $table->date('publication_date')->nullable()->after('url');
        });
    }

    public function down(): void
    {
        Schema::table('outputs', function (Blueprint $table) {
            $table->dropColumn(['doi', 'url', 'publication_date']);
        });
    }
};
