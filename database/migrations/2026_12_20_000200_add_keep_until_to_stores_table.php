<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A demo store prepared for a client stays until this time, however long it sits idle.
        Schema::table('stores', fn (Blueprint $t) => $t->timestamp('keep_until')->nullable());
    }

    public function down(): void
    {
        Schema::table('stores', fn (Blueprint $t) => $t->dropColumn('keep_until'));
    }
};
