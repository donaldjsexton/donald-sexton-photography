<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('whcc_product_id');
            $table->json('whcc_attributes')->nullable();
            $table->string('label');
            $table->string('category', 20); // small_print | wall_art | album
            $table->unsignedInteger('wholesale_cost_cents');
            $table->decimal('markup_multiplier', 5, 2)->nullable(); // null = category default
            $table->unsignedInteger('retail_price_cents')->nullable(); // override
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['site_id', 'active', 'category']);
        });

        Schema::create('store_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->foreignId('gallery_id')->constrained()->cascadeOnDelete();
            $table->string('buyer_name')->nullable();
            $table->string('buyer_email')->nullable();
            $table->json('shipping_address')->nullable();
            $table->string('status', 24)->default('cart');
            $table->unsignedInteger('subtotal_cents')->default(0);
            $table->unsignedInteger('shipping_cents')->default(0);
            $table->unsignedInteger('tax_cents')->default(0);
            $table->unsignedInteger('total_cents')->default(0);
            $table->string('square_payment_id')->nullable();
            $table->string('whcc_confirmation_id')->nullable();
            $table->timestamps();

            $table->index(['site_id', 'status']);
        });

        Schema::create('store_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('photo_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('unit_price_cents');
            $table->string('whcc_configured_product_id')->nullable();
            $table->string('resolution_warning', 20)->nullable(); // low | acceptable
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_order_items');
        Schema::dropIfExists('store_orders');
        Schema::dropIfExists('store_products');
    }
};
