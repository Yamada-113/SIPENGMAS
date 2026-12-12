<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposal', function (Blueprint $table) {
            $table->enum('kategori', ['Penelitian', 'Pengabdian'])
                ->default('Pengabdian')
                ->after('skema');
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->cascadeOnDelete();
            $table->string('contract_number', 255);
            $table->date('contract_date');
            $table->string('file_path');
            $table->string('original_name');
            $table->unsignedBigInteger('file_size');
            $table->string('mime_type', 100);
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique('proposal_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');

        Schema::table('proposal', function (Blueprint $table) {
            $table->dropColumn('kategori');
        });
    }
};
