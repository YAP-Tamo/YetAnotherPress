<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('inquiries')) {
            Schema::create('inquiries', function (Blueprint $table) {
                $table->id();
                $table->string('company', 120)->nullable();
                $table->string('name', 100);
                $table->string('email', 160);
                $table->string('phone', 40)->nullable();
                $table->string('category', 60)->default('general');
                $table->string('subject', 200);
                $table->text('message');
                $table->string('status', 20)->default('new'); // new, in_progress, done
                $table->text('admin_note')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('lang', 10)->default('ja');
                $table->timestamps();

                $table->index(['status', 'created_at']);
            });
        }

        if (!Schema::hasTable('download_leads')) {
            Schema::create('download_leads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('download_id')->constrained()->cascadeOnDelete();
                $table->string('company', 120)->nullable();
                $table->string('name', 100);
                $table->string('email', 160);
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['download_id', 'created_at']);
            });
        }

        if (!Schema::hasTable('site_domains')) {
            Schema::create('site_domains', function (Blueprint $table) {
                $table->id();
                $table->string('domain', 180)->unique();
                $table->string('site_title', 160);
                $table->string('site_tagline', 255)->nullable();
                $table->string('site_mode', 20)->default('blog'); // blog | corporate
                $table->foreignId('theme_config_id')->nullable()->constrained('theme_configs')->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('downloads', function (Blueprint $table) {
            if (!Schema::hasColumn('downloads', 'require_lead')) {
                $table->boolean('require_lead')->default(false)->after('is_published');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_domains');
        Schema::dropIfExists('download_leads');
        Schema::dropIfExists('inquiries');
        Schema::table('downloads', function (Blueprint $table) {
            if (Schema::hasColumn('downloads', 'require_lead')) {
                $table->dropColumn('require_lead');
            }
        });
    }
};
