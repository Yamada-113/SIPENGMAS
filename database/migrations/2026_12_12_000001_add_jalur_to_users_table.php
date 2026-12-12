<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('jalur', 20)->nullable()->after('role');
        });

        // Akun Wakil Dekan Penelitian yang sudah ada otomatis terhubung ke jalur Penelitian.
        DB::table('users')
            ->where('role', 'Wakil Dekan Penelitian')
            ->update(['jalur' => 'Penelitian']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('jalur');
        });
    }
};
