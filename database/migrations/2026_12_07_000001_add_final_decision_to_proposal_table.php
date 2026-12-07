<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposal', function (Blueprint $table) {
            $table->string('status_keputusan', 20)->nullable();
            $table->text('catatan_keputusan')->nullable();
            $table->foreignId('keputusan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('keputusan_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('proposal', function (Blueprint $table) {
            $table->dropForeign(['keputusan_oleh']);
            $table->dropColumn([
                'status_keputusan',
                'catatan_keputusan',
                'keputusan_oleh',
                'keputusan_pada',
            ]);
        });
    }
};
