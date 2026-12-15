<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ad_units')) {
            Schema::create('ad_units', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('provider', 40)->default('adsense');
                $table->string('placement', 40)->default('sidebar_top');
                $table->longText('code_html');
                $table->json('target_langs')->nullable();
                $table->json('target_categories')->nullable();
                $table->unsignedSmallInteger('weight')->default(100);
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('impressions')->default(0);
                $table->timestamps();

                $table->index(['placement', 'is_active']);
            });
        }

        Schema::table('posts', function (Blueprint $table) {
            if (!Schema::hasColumn('posts', 'disable_ads')) {
                $table->boolean('disable_ads')->default(false)->after('allow_comments');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_units');
        Schema::table('posts', function (Blueprint $table) {
            if (Schema::hasColumn('posts', 'disable_ads')) {
                $table->dropColumn('disable_ads');
            }
        });
    }
};
