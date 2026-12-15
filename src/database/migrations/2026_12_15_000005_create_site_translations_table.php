<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('site_translations')) {
            Schema::create('site_translations', function (Blueprint $table) {
                $table->id();
                $table->string('lang', 10)->unique();
                $table->json('payload_json');
                $table->string('source_hash', 64)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_translations');
    }
};
