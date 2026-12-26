<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kriteria_penilaians', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->text('deskripsi')->nullable();
            $table->decimal('bobot', 8, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('proposal_penilaians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->cascadeOnDelete();
            $table->foreignId('kriteria_penilaian_id')->constrained('kriteria_penilaians')->cascadeOnDelete();
            $table->decimal('nilai', 8, 2)->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('dinilai_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['proposal_id', 'kriteria_penilaian_id']);
        });

        Schema::create('checklist_items', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('label')->nullable();
            $table->string('kode')->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('skema', 100)->nullable();
            $table->string('tahap', 100)->nullable();
            $table->integer('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['skema', 'tahap', 'nama']);
        });

        Schema::create('checklist_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->cascadeOnDelete();
            $table->foreignId('checklist_item_id')->constrained('checklist_items')->cascadeOnDelete();
            $table->string('status', 30)->default('belum_diperiksa');
            $table->text('catatan')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['proposal_id', 'checklist_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_verifications');
        Schema::dropIfExists('checklist_items');
        Schema::dropIfExists('proposal_penilaians');
        Schema::dropIfExists('kriteria_penilaians');
    }
};
