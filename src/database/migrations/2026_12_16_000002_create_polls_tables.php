<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('polls')) {
            Schema::create('polls', function (Blueprint $table) {
                $table->id();
                $table->string('title', 200);
                $table->string('slug', 160)->unique();
                $table->text('description')->nullable();
                $table->string('mode', 20)->default('blog_poll'); // blog_poll | survey
                $table->boolean('show_results_public')->default(true);
                $table->boolean('is_active')->default(true);
                $table->boolean('notify_discord')->default(false);
                $table->timestamp('closes_at')->nullable();
                $table->json('questions_json');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('poll_responses')) {
            Schema::create('poll_responses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
                $table->string('lang', 10)->default('ja');
                $table->char('voter_hash', 20)->index();
                $table->string('respondent_name', 120)->nullable();
                $table->json('answers_json');
                $table->timestamp('created_at')->useCurrent();

                $table->index(['poll_id', 'voter_hash']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_responses');
        Schema::dropIfExists('polls');
    }
};
