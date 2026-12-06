<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposal', function (Blueprint $table) {
            $table->string('file_proposal_original_name')->nullable();
            $table->unsignedBigInteger('file_proposal_size')->nullable();
            $table->string('file_proposal_mime_type', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('proposal', function (Blueprint $table) {
            $table->dropColumn([
                'file_proposal_original_name',
                'file_proposal_size',
                'file_proposal_mime_type',
            ]);
        });
    }
};
