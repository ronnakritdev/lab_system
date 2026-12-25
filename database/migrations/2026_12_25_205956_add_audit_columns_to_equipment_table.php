<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("SET SESSION sql_mode = ''");
        }

        if (! Schema::hasColumn('equipment', 'created_by')) {
            Schema::table('equipment', function (Blueprint $table): void {
                $table->foreignId('created_by')
                    ->nullable()
                    ->after('created_at')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        } else {
            Schema::table('equipment', function (Blueprint $table): void {
                $table->foreign('created_by')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('equipment', 'updated_by')) {
            Schema::table('equipment', function (Blueprint $table): void {
                $table->foreignId('updated_by')
                    ->nullable()
                    ->after('updated_at')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        } else {
            Schema::table('equipment', function (Blueprint $table): void {
                $table->foreign('updated_by')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('updated_by');
            $table->dropConstrainedForeignId('created_by');
        });
    }
};
