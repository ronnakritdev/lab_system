<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->unique('email'));   // ค่า NULL ซ้ำกันได้
    }
    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropUnique(['email']));
    }
};