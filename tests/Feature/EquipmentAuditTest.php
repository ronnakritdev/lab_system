<?php

namespace Tests\Feature;

use App\Imports\EquipmentImport;
use App\Models\Equipment;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class EquipmentAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_records_the_authenticated_creator(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();

        $response = $this->actingAs($admin)->post(route('equipment.store', $lab), [
            'asset_code' => 'AUDIT-001',
            'name' => 'Audit Equipment',
            'status' => 'available',
            'needs_calibration' => '0',
            'calibration_interval_months' => '0',
        ]);

        $response->assertRedirect(route('equipment.index', $lab));
        $this->assertDatabaseHas('equipment', [
            'asset_code' => 'AUDIT-001',
            'created_by' => $admin->id,
        ]);
    }

    public function test_update_records_the_authenticated_updater(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();
        $equipment = Equipment::create([
            'asset_code' => 'AUDIT-002',
            'name' => 'Old Name',
            'lab_id' => $lab->id,
            'responsible_id1' => $admin->id,
            'status' => 'available',
            'needs_calibration' => false,
            'calibration_interval_months' => 0,
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->put(route('equipment.update', $equipment), [
            'asset_code' => 'AUDIT-002',
            'name' => 'Updated Name',
            'status' => 'available',
            'needs_calibration' => '0',
            'calibration_interval_months' => '0',
        ]);

        $response->assertRedirect(route('equipment.index', $lab));
        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'name' => 'Updated Name',
            'updated_by' => $admin->id,
        ]);
    }

    public function test_non_responsible_lab_admin_cannot_see_or_use_edit_route(): void
    {
        [$lab, $responsible] = $this->createLabAndAdmin();
        $equipment = Equipment::create([
            'asset_code' => 'AUDIT-003',
            'name' => 'Restricted Equipment',
            'lab_id' => $lab->id,
            'responsible_id1' => $responsible->id,
            'status' => 'available',
            'needs_calibration' => false,
            'calibration_interval_months' => 0,
        ]);
        $otherAdmin = User::create([
            'name' => 'Other Lab Admin',
            'employee_id' => 'AUDIT-OTHER-ADMIN',
            'password' => 'password',
            'role' => 'admin',
            'lab_id' => $lab->id,
        ]);

        $this->actingAs($otherAdmin)
            ->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertDontSee('href="'.route('equipment.edit', $equipment).'"', false);

        $this->actingAs($otherAdmin)
            ->get(route('equipment.edit', $equipment))
            ->assertForbidden();

        $this->actingAs($otherAdmin)
            ->put(route('equipment.update', $equipment), [
                'asset_code' => 'AUDIT-003',
                'name' => 'Forbidden Update',
                'status' => 'available',
                'needs_calibration' => '0',
                'calibration_interval_months' => '0',
            ])
            ->assertForbidden();
    }

    public function test_import_records_creator_and_updater_separately(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();
        $import = new EquipmentImport($admin->id, $lab->id);

        $import->collection(new Collection([
            collect([
                'รหัสครุภัณฑ์' => 'AUDIT-IMPORT',
                'ชื่อเครื่องมือ' => 'Imported Equipment',
                'สถานะ' => 'available',
                'ต้องสอบเทียบ' => 'ไม่',
            ]),
        ]));

        $this->assertSame([], $import->errors);
        $this->assertSame(1, $import->imported);
        $equipment = Equipment::where('asset_code', 'AUDIT-IMPORT')->firstOrFail();
        $this->assertSame($admin->id, $equipment->created_by);
        $this->assertNull($equipment->updated_by);

        $import->collection(new Collection([
            collect([
                'asset_code' => 'AUDIT-IMPORT',
                'name' => 'Updated Import',
                'status' => 'available',
                'needs_calibration' => false,
            ]),
        ]));

        $equipment->refresh();
        $this->assertSame($admin->id, $equipment->created_by);
        $this->assertSame($admin->id, $equipment->updated_by);
        $this->assertSame('Updated Import', $equipment->name);
    }

    public function test_import_maps_database_columns_from_excel(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();
        $responsible = User::create([
            'name' => 'Responsible User',
            'employee_id' => 'RESPONSIBLE-001',
            'password' => 'password',
            'role' => 'user',
            'lab_id' => $lab->id,
        ]);
        $import = new EquipmentImport($admin->id, $lab->id);

        $import->collection(new Collection([
            collect([
                'asset_code' => 'AUDIT-FULL',
                'name' => 'Full Imported Equipment',
                'lab_id' => $lab->id,
                'responsible_id1' => $responsible->id,
                'brand' => 'Brand',
                'model' => 'Model',
                'serial_no' => 'SERIAL-001',
                'location' => 'Room 1',
                'image' => 'equipment/one.jpg',
                'image_2' => 'equipment/two.jpg',
                'image_3' => 'equipment/three.jpg',
                'image_4' => 'equipment/four.jpg',
                'status' => 'available',
                'description' => 'Description',
                'note' => 'Note',
                'acquired_date' => '2026-01-02',
                'needs_calibration' => '1',
                'calibration_interval_months' => '12',
                'last_calibration_date' => '2026-02-03',
                'next_calibration_date' => '2027-02-03',
                'calibration_notified_at' => '2026-12-01',
                'created_at' => '2026-01-01 08:30:00',
                'created_by' => $admin->id,
                'updated_at' => '2026-12-25 10:30:00',
                'updated_by' => $admin->id,
            ]),
        ]));

        $this->assertSame([], $import->errors);
        $this->assertSame(1, $import->imported);
        $this->assertDatabaseHas('equipment', [
            'asset_code' => 'AUDIT-FULL',
            'name' => 'Full Imported Equipment',
            'lab_id' => $lab->id,
            'responsible_id1' => $responsible->id,
            'brand' => 'Brand',
            'model' => 'Model',
            'serial_no' => 'SERIAL-001',
            'location' => 'Room 1',
            'image' => 'equipment/one.jpg',
            'image_2' => 'equipment/two.jpg',
            'image_3' => 'equipment/three.jpg',
            'image_4' => 'equipment/four.jpg',
            'status' => 'available',
            'description' => 'Description',
            'note' => 'Note',
            'acquired_date' => '2026-01-02 00:00:00',
            'needs_calibration' => 1,
            'calibration_interval_months' => 12,
            'last_calibration_date' => '2026-02-03 00:00:00',
            'next_calibration_date' => '2027-02-03 00:00:00',
            'calibration_notified_at' => '2026-12-01 00:00:00',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $equipment = Equipment::where('asset_code', 'AUDIT-FULL')->firstOrFail();
        $this->assertSame('2026-01-01 08:30:00', $equipment->created_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-25 10:30:00', $equipment->updated_at->format('Y-m-d H:i:s'));
    }

    private function createLabAndAdmin(): array
    {
        $lab = Lab::create([
            'code' => 'AUDIT',
            'name' => 'Audit Lab',
            'slug' => 'audit-lab',
        ]);
        $admin = User::create([
            'name' => 'Audit Admin',
            'employee_id' => 'AUDIT-ADMIN',
            'password' => 'password',
            'role' => 'admin',
            'lab_id' => $lab->id,
        ]);

        return [$lab, $admin];
    }
}
