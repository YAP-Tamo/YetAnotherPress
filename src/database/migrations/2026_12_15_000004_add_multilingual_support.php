<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            if (!Schema::hasColumn('posts', 'source_lang')) {
                $table->string('source_lang', 10)->default('ja')->after('type');
            }
        });

        if (!Schema::hasTable('post_translations')) {
            Schema::create('post_translations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->constrained()->cascadeOnDelete();
                $table->string('lang', 10);
                $table->string('title', 255);
                $table->text('excerpt')->nullable();
                $table->longText('content_md');
                $table->longText('content_html');
                $table->string('meta_title', 255)->nullable();
                $table->string('meta_description', 500)->nullable();
                $table->string('translated_by', 30)->default('gemini');
                $table->string('source_hash', 64)->nullable();
                $table->timestamps();

                $table->unique(['post_id', 'lang']);
                $table->index('lang');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('post_translations');
        Schema::table('posts', function (Blueprint $table) {
            if (Schema::hasColumn('posts', 'source_lang')) {
                $table->dropColumn('source_lang');
            }
        });
    }
};
