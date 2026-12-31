<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'email')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('email')->nullable();
            });
        }

        if (! Schema::hasTable('email_blast_logs')) {
            Schema::create('email_blast_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('subject');
                $table->longText('body');
                $table->unsignedInteger('total_recipients')->default(0);
                $table->unsignedInteger('success_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->timestamp('sent_at')->nullable();
                $table->string('status')->default('queued');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('publication_sync_logs')) {
            Schema::create('publication_sync_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('trigger_type')->default('scheduled');
                $table->string('status')->default('queued');
                $table->unsignedInteger('total_synced')->default(0);
                $table->text('error_message')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('publikasi_dosen')) {
            Schema::create('publikasi_dosen', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('external_id')->nullable();
                $table->string('hash', 64);
                $table->string('title');
                $table->text('authors')->nullable();
                $table->string('venue')->nullable();
                $table->integer('year')->nullable();
                $table->string('doi')->nullable();
                $table->string('url', 2048)->nullable();
                $table->boolean('is_verified')->default(false);
                $table->timestamp('verified_at')->nullable();
                $table->string('source')->default('scholar');
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'hash']);
                $table->index(['user_id', 'external_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('publikasi_dosen');
        Schema::dropIfExists('publication_sync_logs');
        Schema::dropIfExists('email_blast_logs');
    }
};
