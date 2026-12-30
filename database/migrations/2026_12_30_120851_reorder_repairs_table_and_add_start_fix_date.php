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
                $table->date('start_fix_date')->nullable()->after('issue');
            });
            $this->reorderMySqlColumns(withStartFixDate: true);
        } elseif ($driver === 'sqlite') {
            $this->rebuildRepairsTable(withStartFixDate: true);
        } else {
            throw new RuntimeException("Unsupported database driver: {$driver}");
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            Schema::table('repairs', function ($table): void {
                $table->dropColumn('start_fix_date');
            });
            $this->reorderMySqlColumns(withStartFixDate: false);
        } elseif ($driver === 'sqlite') {
            $this->rebuildRepairsTable(withStartFixDate: false);
        } else {
            throw new RuntimeException("Unsupported database driver: {$driver}");
        }
    }

    private function reorderMySqlColumns(bool $withStartFixDate): void
    {
        DB::statement('ALTER TABLE repairs MODIFY equipment_id BIGINT UNSIGNED NOT NULL AFTER id');
        DB::statement('ALTER TABLE repairs MODIFY report_date DATE NOT NULL AFTER equipment_id');
        DB::statement('ALTER TABLE repairs MODIFY issue TEXT NOT NULL AFTER report_date');

        if ($withStartFixDate) {
            DB::statement('ALTER TABLE repairs MODIFY start_fix_date DATE NULL AFTER issue');
            DB::statement('ALTER TABLE repairs MODIFY vendor VARCHAR(255) NULL AFTER start_fix_date');
            DB::statement('ALTER TABLE repairs MODIFY fixed_date DATE NULL AFTER vendor');
            DB::statement('ALTER TABLE repairs MODIFY action_taken TEXT NULL AFTER fixed_date');
            DB::statement('ALTER TABLE repairs MODIFY cost DECIMAL(12, 2) NULL AFTER action_taken');
        } else {
            DB::statement('ALTER TABLE repairs MODIFY action_taken TEXT NULL AFTER issue');
            DB::statement('ALTER TABLE repairs MODIFY vendor VARCHAR(255) NULL AFTER action_taken');
            DB::statement('ALTER TABLE repairs MODIFY cost DECIMAL(12, 2) NULL AFTER vendor');
            DB::statement('ALTER TABLE repairs MODIFY fixed_date DATE NULL AFTER cost');
        }

        DB::statement("ALTER TABLE repairs MODIFY status ENUM(
            'reported', 'in_progress', 'fixed', 'unrepairable'
        ) NOT NULL DEFAULT 'reported' AFTER "
            .($withStartFixDate ? 'cost' : 'fixed_date'));
        DB::statement('ALTER TABLE repairs MODIFY recorded_by BIGINT UNSIGNED NULL AFTER status');
        DB::statement('ALTER TABLE repairs MODIFY created_at TIMESTAMP NULL AFTER recorded_by');
        DB::statement('ALTER TABLE repairs MODIFY updated_at TIMESTAMP NULL AFTER created_at');
    }

    private function rebuildRepairsTable(bool $withStartFixDate): void
    {
        $startFixDateColumn = $withStartFixDate ? 'start_fix_date date NULL,' : '';
        $startFixDateSelect = $withStartFixDate ? 'NULL,' : '';

        Schema::disableForeignKeyConstraints();

        DB::statement("
            CREATE TABLE repairs_new (
                id integer primary key autoincrement not null,
                equipment_id integer not null,
                report_date date not null,
                issue text not null,
                {$startFixDateColumn}
                vendor varchar NULL,
                fixed_date date NULL,
                action_taken text NULL,
                cost numeric(12, 2) NULL,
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
                id, equipment_id, report_date, issue,
                '.($withStartFixDate ? 'start_fix_date,' : '')."
                vendor, fixed_date, action_taken, cost, status, recorded_by, created_at, updated_at
            )
            SELECT
                id, equipment_id, report_date, issue,
                {$startFixDateSelect}
                vendor, fixed_date, action_taken, cost, status, recorded_by, created_at, updated_at
            FROM repairs
        ");

        DB::statement('DROP TABLE repairs');
        DB::statement('ALTER TABLE repairs_new RENAME TO repairs');

        Schema::enableForeignKeyConstraints();
    }
};
