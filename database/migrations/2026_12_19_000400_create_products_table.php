<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('slug');
            $t->string('short_description')->nullable();
            $t->text('description')->nullable();
            $t->string('sku')->nullable();
            $t->string('unit_label')->nullable();
            $t->decimal('unit_quantity', 10, 3)->nullable();
            $t->string('unit_measure', 10)->nullable();
            $t->unsignedInteger('weight_grams')->default(0);
            $t->unsignedBigInteger('price_minor');
            $t->unsignedBigInteger('sale_price_minor')->nullable();
            $t->timestamp('sale_starts_at')->nullable();
            $t->timestamp('sale_ends_at')->nullable();
            $t->enum('status', ['active', 'draft', 'archived'])->default('draft');
            $t->boolean('is_featured')->default(false);
            $t->boolean('allow_preorder')->default(false);
            $t->string('preorder_note')->nullable();
            $t->integer('sort')->default(0);
            $t->timestamps();
            $t->unique(['store_id', 'slug']);
        });

        Schema::create('category_product', function (Blueprint $t) {
            $t->foreignId('category_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->primary(['category_id', 'product_id']);
        });

        Schema::create('product_variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('sku')->nullable();
            $t->unsignedBigInteger('price_minor')->nullable();
            $t->unsignedInteger('stock')->default(0);
            $t->unsignedInteger('low_stock_threshold')->default(5);
            $t->integer('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('product_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('path_sm');
            $t->string('path_md');
            $t->string('path_lg');
            $t->string('alt')->nullable();
            $t->integer('sort')->default(0);
            $t->boolean('is_primary')->default(false);
            $t->timestamps();
        });

        Schema::create('inventory_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $t->integer('change');
            $t->enum('reason', ['order_confirmed', 'order_cancelled', 'manual']);
            $t->unsignedBigInteger('order_id')->nullable(); // FK added with the orders table
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['inventory_movements', 'product_images', 'product_variants', 'category_product', 'products'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
