<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposal', function (Blueprint $table) {
            $table->index(['kategori', 'status_progress'], 'proposal_kategori_status_idx');
            $table->index(['kategori', 'user_id', 'created_at'], 'proposal_kategori_user_created_idx');
        });

        Schema::table('proposal_lampiran', function (Blueprint $table) {
            $table->index(['proposal_id', 'kategori'], 'proposal_lampiran_proposal_kategori_idx');
        });
    }

    public function down(): void
    {
        Schema::table('proposal_lampiran', function (Blueprint $table) {
            $table->dropIndex('proposal_lampiran_proposal_kategori_idx');
        });

        Schema::table('proposal', function (Blueprint $table) {
            $table->dropIndex('proposal_kategori_status_idx');
            $table->dropIndex('proposal_kategori_user_created_idx');
        });
    }
};
