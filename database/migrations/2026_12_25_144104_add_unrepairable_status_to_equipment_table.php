<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE equipment MODIFY status ENUM(
                'available',
                'available_no_loan',
                'reserved',
                'borrowed',
                'repair',
                'calibrating',
                'lost',
                'retired',
                'unrepairable'
            ) NOT NULL DEFAULT 'available'");
        } elseif ($driver === 'sqlite') {
            Schema::table('equipment', function (Blueprint $table): void {
                $table->enum('status', [
                    'available',
                    'available_no_loan',
                    'reserved',
                    'borrowed',
                    'repair',
                    'calibrating',
                    'lost',
                    'retired',
                    'unrepairable',
                ])->default('available')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::table('equipment')
                ->where('status', 'unrepairable')
                ->update(['status' => 'repair']);

            DB::statement("SET SESSION sql_mode = ''");
            DB::statement("ALTER TABLE equipment MODIFY status ENUM(
                'available',
                'available_no_loan',
                'reserved',
                'borrowed',
                'repair',
                'calibrating',
                'lost',
                'retired'
            ) NOT NULL DEFAULT 'available'");
        } elseif ($driver === 'sqlite') {
            DB::table('equipment')
                ->where('status', 'unrepairable')
                ->update(['status' => 'repair']);

            Schema::table('equipment', function (Blueprint $table): void {
                $table->enum('status', [
                    'available',
                    'available_no_loan',
                    'reserved',
                    'borrowed',
                    'repair',
                    'calibrating',
                    'lost',
                    'retired',
                ])->default('available')->change();
            });
        }
    }
};
