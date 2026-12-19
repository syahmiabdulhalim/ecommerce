<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', fn (Blueprint $t) => $t->json('checklist_waivers')->nullable());
    }

    public function down(): void
    {
        Schema::table('store_settings', fn (Blueprint $t) => $t->dropColumn('checklist_waivers'));
    }
};
