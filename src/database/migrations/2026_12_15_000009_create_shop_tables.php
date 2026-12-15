<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->string('name', 160);
                $table->string('slug', 180)->unique();
                $table->string('type', 20)->default('physical'); // physical | digital
                $table->unsignedInteger('price_jpy');
                $table->integer('stock')->nullable(); // null = unlimited
                $table->text('description_md')->nullable();
                $table->text('description_html')->nullable();
                $table->string('image_url', 255)->nullable();
                $table->foreignId('download_id')->nullable()->constrained('downloads')->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(10);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_number', 40)->unique();
                $table->string('stripe_session_id', 160)->nullable()->unique();
                $table->string('customer_name', 100);
                $table->string('customer_email', 160);
                $table->text('shipping_address')->nullable();
                $table->unsignedInteger('subtotal_jpy')->default(0);
                $table->unsignedInteger('shipping_jpy')->default(0);
                $table->unsignedInteger('total_jpy')->default(0);
                $table->string('payment_status', 20)->default('pending'); // pending, paid, failed, refunded
                $table->string('fulfillment_status', 20)->default('unfulfilled'); // unfulfilled, shipped, delivered, digital_ready
                $table->string('tracking_number', 100)->nullable();
                $table->string('download_token', 64)->nullable();
                $table->timestamp('download_expires_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();

                $table->index(['payment_status', 'created_at']);
            });
        }

        if (!Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
                $table->string('product_name', 160);
                $table->string('product_type', 20)->default('physical');
                $table->unsignedInteger('unit_price_jpy');
                $table->unsignedInteger('quantity')->default(1);
                $table->unsignedBigInteger('download_id')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
    }
};
