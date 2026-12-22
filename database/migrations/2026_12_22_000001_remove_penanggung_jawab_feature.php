<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('evaluation_checklists');
        Schema::dropIfExists('proposal_penanggung_jawab_histories');

        if (Schema::hasColumn('proposal', 'penanggung_jawab_id')) {
            Schema::table('proposal', function (Blueprint $table) {
                $table->dropForeign(['penanggung_jawab_id']);
                $table->dropColumn('penanggung_jawab_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('proposal', function (Blueprint $table) {
            $table->foreignId('penanggung_jawab_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::create('proposal_penanggung_jawab_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->cascadeOnDelete();
            $table->foreignId('previous_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('previous_user_name')->nullable();
            $table->foreignId('new_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('new_user_name');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('assigned_by_name');
            $table->timestamps();
        });

        Schema::create('evaluation_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('proposal')->cascadeOnDelete();
            $table->foreignId('evaluator_id')->constrained('users')->restrictOnDelete();
            $table->json('checklist_items');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['proposal_id', 'evaluator_id']);
        });
    }
};
