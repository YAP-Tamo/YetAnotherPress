<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->string('slug', 180)->unique();
            $table->string('version', 40)->default('1.0.0');
            $table->string('category', 60)->default('Game');
            $table->text('description')->nullable();
            $table->string('original_name', 255);
            $table->string('filename', 255)->unique();
            $table->string('disk_path', 255);
            $table->string('mime_type', 120)->default('application/octet-stream');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('sha256', 64);
            $table->unsignedBigInteger('download_count')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('downloads');
    }
};
