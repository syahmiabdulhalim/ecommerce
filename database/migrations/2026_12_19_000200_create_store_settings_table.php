<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('business_name');
            $t->string('tagline')->nullable();
            $t->string('logo_path')->nullable();
            $t->string('address')->nullable();
            $t->string('plus_code')->nullable();
            $t->text('opening_hours')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('whatsapp_number')->nullable(); // E.164
            $t->string('currency_code', 8);
            $t->string('currency_format', 32);
            $t->string('currency_symbol', 8);
            $t->unsignedTinyInteger('currency_display_decimals')->default(0);
            $t->string('locale', 8)->default('en');
            $t->string('timezone', 64);
            $t->string('phone_country_code', 6);
            $t->unsignedInteger('min_order_minor')->nullable();
            $t->unsignedInteger('free_delivery_threshold_minor')->nullable();
            $t->json('checkout_modes')->nullable();
            $t->json('payment_methods')->nullable();
            $t->json('theme')->nullable();
            $t->string('hero_text')->nullable();
            $t->unsignedInteger('tax_rate_bp')->default(0);
            $t->boolean('prices_include_tax')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
    }
};
