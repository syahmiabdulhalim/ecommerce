<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('store_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $t->enum('role', ['owner', 'staff', 'viewer', 'platform'])->default('owner')->after('password');
            $t->string('phone')->nullable()->after('email');
            // MySQL allows several NULL store_id rows with the same email, so platform emails are not DB-unique.
            $t->dropUnique(['email']);
            $t->unique(['store_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropForeign(['store_id']);
            $t->dropUnique(['store_id', 'email']);
            $t->unique('email');
            $t->dropColumn(['store_id', 'role', 'phone']);
        });
    }
};
