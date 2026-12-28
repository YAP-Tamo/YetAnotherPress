<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('chat_rooms')) {
            Schema::create('chat_rooms', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 100)->unique();
                $table->string('title', 160);
                $table->text('description')->nullable();
                $table->string('mode', 20)->default('instant'); // instant | moderated | readonly
                $table->boolean('ai_moderation')->default(true);
                $table->boolean('block_urls')->default(true);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('chat_messages')) {
            Schema::create('chat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chat_room_id')->constrained('chat_rooms')->cascadeOnDelete();
                $table->string('author_name', 80);
                $table->text('body');
                $table->boolean('is_admin')->default(false);
                $table->string('status', 20)->default('approved'); // approved | pending | rejected
                $table->string('moderation_score', 20)->default('safe'); // safe | suspect | blocked | manual
                $table->string('moderation_reason', 255)->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamps();
                $table->index(['chat_room_id', 'status', 'id']);
            });
        }

        if (!Schema::hasTable('file_submissions')) {
            Schema::create('file_submissions', function (Blueprint $table) {
                $table->id();
                $table->string('submitter_name', 100);
                $table->string('submitter_email', 160)->nullable();
                $table->string('title', 180);
                $table->text('description')->nullable();
                $table->string('category', 40)->default('software');
                $table->string('version', 40)->nullable();
                $table->string('original_name', 255);
                $table->string('stored_path', 255);
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->string('sha256', 64)->index();
                $table->string('scan_status', 20)->default('warning'); // ok | warning | ng
                $table->unsignedTinyInteger('scan_score')->default(0);
                $table->longText('scan_report_json')->nullable();
                $table->string('status', 20)->default('pending'); // pending | approved | rejected
                $table->unsignedBigInteger('published_download_id')->nullable();
                $table->text('admin_note')->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->timestamps();
                $table->index(['status', 'scan_status', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('file_submissions');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_rooms');
    }
};
