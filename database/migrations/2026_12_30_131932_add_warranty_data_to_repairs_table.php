<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            Schema::table('repairs', function ($table): void {
                $table->text('warranty_data')->nullable()->after('cost');
            });
        } elseif ($driver === 'sqlite') {
            $this->rebuildRepairsTable(withWarrantyData: true);
        } else {
            throw new RuntimeException("Unsupported database driver: {$driver}");
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            Schema::table('repairs', function ($table): void {
                $table->dropColumn('warranty_data');
            });
        } elseif ($driver === 'sqlite') {
            $this->rebuildRepairsTable(withWarrantyData: false);
        } else {
            throw new RuntimeException("Unsupported database driver: {$driver}");
        }
    }

    private function rebuildRepairsTable(bool $withWarrantyData): void
    {
        $warrantyDataColumn = $withWarrantyData ? 'warranty_data text NULL,' : '';
        $warrantyDataSelect = $withWarrantyData ? 'NULL,' : '';

        Schema::disableForeignKeyConstraints();

        DB::statement("
            CREATE TABLE repairs_new (
                id integer primary key autoincrement not null,
                equipment_id integer not null,
                report_date date not null,
                issue text not null,
                start_fix_date date NULL,
                vendor varchar NULL,
                fixed_date date NULL,
                action_taken text NULL,
                cost numeric(12, 2) NULL,
                {$warrantyDataColumn}
                status varchar check (status in ('reported', 'in_progress', 'fixed', 'unrepairable')) not null default 'reported',
                recorded_by integer NULL,
                created_at datetime NULL,
                updated_at datetime NULL,
                foreign key (equipment_id) references equipment(id),
                foreign key (recorded_by) references users(id) on delete set null
            )
        ");

        DB::statement('
            INSERT INTO repairs_new (
                id, equipment_id, report_date, issue, start_fix_date,
                vendor, fixed_date, action_taken, cost,
                '.($withWarrantyData ? 'warranty_data,' : '')."
                status, recorded_by, created_at, updated_at
            )
            SELECT
                id, equipment_id, report_date, issue, start_fix_date,
                vendor, fixed_date, action_taken, cost,
                {$warrantyDataSelect}
                status, recorded_by, created_at, updated_at
            FROM repairs
        ");

        DB::statement('DROP TABLE repairs');
        DB::statement('ALTER TABLE repairs_new RENAME TO repairs');

        Schema::enableForeignKeyConstraints();
    }
};
