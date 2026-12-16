<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('showcase_submissions')) {
            Schema::create('showcase_submissions', function (Blueprint $table) {
                $table->id();
                $table->string('site_url', 255)->unique();
                $table->string('site_domain', 190)->index();
                $table->string('site_title', 160);
                $table->string('site_tagline', 255)->nullable();
                $table->string('source_lang', 16)->default('ja');
                $table->string('banner_url', 255)->nullable();
                $table->string('yap_version', 40)->nullable();
                $table->json('features_json')->nullable();
                $table->string('draft_title', 200);
                $table->string('draft_excerpt', 350)->nullable();
                $table->longText('draft_md');
                $table->text('owner_note')->nullable();
                $table->string('manage_token_hash', 64);
                $table->string('status', 24)->default('pending'); // pending | approved | rejected | withdrawn
                $table->text('rejection_reason')->nullable();
                $table->foreignId('post_id')->nullable()->constrained('posts')->nullOnDelete();
                $table->string('published_url', 255)->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at'], 'showcase_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('showcase_submissions');
    }
};
