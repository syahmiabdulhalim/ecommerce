<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained()->cascadeOnDelete();
            $t->enum('key', ['about', 'faq', 'shipping', 'returns', 'payment_safety', 'terms', 'privacy', 'contact']);
            $t->string('title');
            $t->text('body'); // markdown
            $t->timestamp('updated_at')->nullable();
            $t->unique(['store_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
