<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('number', 16);
            $t->enum('mode', ['whatsapp', 'manual', 'gateway'])->default('whatsapp');
            $t->enum('status', ['pending_payment', 'paid', 'processing', 'shipped', 'completed', 'cancelled', 'returned'])->default('pending_payment');
            $t->string('buyer_name');
            $t->string('buyer_phone', 24);
            $t->string('buyer_email')->nullable();
            $t->json('recipient')->nullable();
            $t->foreignId('shipping_zone_id')->nullable()->constrained()->nullOnDelete();
            $t->json('shipping_snapshot');
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('subtotal_minor');
            $t->unsignedBigInteger('shipping_minor');
            $t->unsignedBigInteger('discount_minor')->default(0);
            $t->unsignedBigInteger('total_minor');
            $t->string('currency_code', 8);
            $t->string('payment_method_key', 32);
            $t->string('idempotency_key', 64);
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('tracking_company')->nullable();
            $t->string('tracking_number')->nullable();
            $t->text('internal_notes')->nullable();
            $t->timestamps();
            $t->unique(['store_id', 'number']);
            $t->unique(['store_id', 'idempotency_key']);
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $t->string('product_name');
            $t->string('variant_name');
            $t->unsignedBigInteger('unit_price_minor');
            $t->unsignedInteger('qty');
            $t->unsignedBigInteger('line_total_minor');
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->enum('mode', ['whatsapp', 'manual', 'gateway'])->default('whatsapp');
            $t->string('method_key', 32);
            $t->string('holder_name')->nullable();
            $t->string('account_number')->nullable();
            $t->string('reference', 16);
            $t->enum('status', ['pending', 'received', 'failed'])->default('pending');
            $t->unsignedBigInteger('amount_minor');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
