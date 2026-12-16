<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('reservation_services')) {
            Schema::create('reservation_services', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('slug', 120)->unique();
                $table->string('title', 160);
                $table->string('category', 60)->default('general');
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('duration_minutes')->default(60);
                $table->unsignedSmallInteger('capacity_per_slot')->default(1);
                $table->json('slot_times_json')->nullable();
                $table->json('closed_weekdays_json')->nullable();
                $table->unsignedSmallInteger('advance_days_max')->default(30);
                $table->unsignedSmallInteger('retention_days')->default(7);
                $table->boolean('require_contact')->default(true);
                $table->boolean('auto_confirm')->default(true);
                $table->boolean('notify_discord')->default(true);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('reservations')) {
            Schema::create('reservations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('service_id')->constrained('reservation_services')->cascadeOnDelete();
                $table->string('reservation_code', 32)->unique();
                $table->date('reserved_date');
                $table->string('time_slot', 16);
                $table->unsignedSmallInteger('party_size')->default(1);
                $table->string('status', 24)->default('confirmed'); // confirmed | pending | cancelled | completed
                $table->text('guest_name_enc')->nullable();
                $table->text('guest_contact_enc')->nullable();
                $table->text('guest_note_enc')->nullable();
                $table->string('cancel_token_hash', 64);
                $table->string('ip_hash', 64)->nullable();
                $table->timestamp('shredded_at')->nullable();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->index(['service_id', 'reserved_date', 'time_slot', 'status'], 'res_slot_lookup_idx');
                $table->index(['reserved_date', 'shredded_at'], 'res_shred_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('reservation_services');
    }
};
