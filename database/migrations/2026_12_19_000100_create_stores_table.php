<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->char('ref_code', 8)->nullable()->unique();
            $t->string('domain')->nullable()->unique();
            $t->boolean('is_template')->default(false);
            $t->boolean('is_demo')->default(false);
            $t->string('prospect_tag')->nullable();
            $t->enum('status', ['active', 'expired'])->default('active');
            $t->timestamp('last_activity_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
