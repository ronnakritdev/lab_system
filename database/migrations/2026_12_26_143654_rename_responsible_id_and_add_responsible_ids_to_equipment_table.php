<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->renameColumn('responsible_id', 'responsible_id1');
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->foreignId('responsible_id2')->nullable()
                ->after('responsible_id1')
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('responsible_id3')->nullable()
                ->after('responsible_id2')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropConstrainedForeignId('responsible_id3');
            $table->dropConstrainedForeignId('responsible_id2');
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->renameColumn('responsible_id1', 'responsible_id');
        });
    }
};
