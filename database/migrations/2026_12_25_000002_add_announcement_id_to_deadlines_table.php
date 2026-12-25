<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deadlines', function (Blueprint $table) {
            $table->foreignId('announcement_id')
                ->nullable()
                ->after('type')
                ->constrained('announcements')
                ->nullOnDelete();

            $table->dropUnique('deadlines_type_unique');
            $table->unique(['type', 'announcement_id'], 'deadlines_type_announcement_unique');
        });
    }

    public function down(): void
    {
        Schema::table('deadlines', function (Blueprint $table) {
            $table->dropUnique('deadlines_type_announcement_unique');
            $table->unique('type', 'deadlines_type_unique');
            $table->dropConstrainedForeignId('announcement_id');
        });
    }
};
