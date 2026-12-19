<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->enum('type', ['delivery', 'pickup'])->default('delivery');
            $t->unsignedInteger('fee_minor')->default(0);
            $t->unsignedInteger('per_kg_minor')->nullable();
            $t->string('eta_text')->nullable();
            $t->time('cutoff_time')->nullable();
            $t->string('pickup_address')->nullable();
            $t->string('pickup_hours')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_zones');
    }
};
