<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Encrypted (model cast): the shared password of a demo store's sample accounts.
        Schema::table('stores', fn (Blueprint $t) => $t->text('demo_password')->nullable());
    }

    public function down(): void
    {
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn('demo_password'));
    }
};
