<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->date('viewed_date')->index();
            $table->string('lang', 10)->default('ja')->index();
            $table->unsignedBigInteger('post_id')->nullable()->index();
            $table->string('path', 255);
            $table->string('referer_host', 120)->nullable()->index();
            $table->char('visitor_hash', 16)->index();
            $table->boolean('is_bot')->default(false)->index();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['viewed_date', 'is_bot']);
            $table->index(['viewed_date', 'lang', 'is_bot']);
            $table->index(['post_id', 'lang', 'is_bot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
