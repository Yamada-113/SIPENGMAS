<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposal', function (Blueprint $table) {
            if (! Schema::hasColumn('proposal', 'dana_disetujui')) {
                $table->decimal('dana_disetujui', 15, 2)->nullable();
            }
            if (! Schema::hasColumn('proposal', 'masukan_reviewer')) {
                $table->text('masukan_reviewer')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('proposal', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['dana_disetujui', 'masukan_reviewer'],
                fn (string $column): bool => Schema::hasColumn('proposal', $column)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
