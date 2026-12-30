<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentUnrepairableTest extends TestCase
{
    use RefreshDatabase;

    public function test_unrepairable_status_can_be_saved_and_cannot_be_requested(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();

        $response = $this->actingAs($admin)->post(route('equipment.store', $lab), [
            'asset_code' => 'UNREPAIRABLE-001',
            'name' => 'Broken Equipment',
            'status' => 'unrepairable',
            'needs_calibration' => '0',
            'calibration_interval_months' => '0',
        ]);

        $response->assertRedirect(route('equipment.index', $lab));
        $equipment = Equipment::where('asset_code', 'UNREPAIRABLE-001')->firstOrFail();
        $this->assertFalse($equipment->canBeRequested());
        $this->assertSame('เสียซ่อมไม่ได้ (Unrepairable)', $equipment->status_label);
    }

    public function test_borrow_request_is_rejected_when_equipment_is_unrepairable(): void
    {
        [$lab] = $this->createLabAndAdmin();
        $equipment = $this->createEquipment($lab, 'unrepairable');
        $user = User::create([
            'name' => 'Borrower',
            'employee_id' => 'BORROWER-001',
            'password' => 'password',
            'role' => 'user',
            'lab_id' => $lab->id,
        ]);

        $response = $this->actingAs($user)->post(route('borrowings.store', $equipment), [
            'start_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'end_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'purpose' => 'Test borrowing',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'เครื่องมือนี้ไม่เปิดให้ยืมในขณะนี้');
        $this->assertDatabaseMissing('borrowings', ['equipment_id' => $equipment->id]);
    }

    public function test_repair_unrepairable_status_updates_equipment_status(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();
        $equipment = $this->createEquipment($lab, 'repair');
        $repair = $equipment->repairs()->create([
            'report_date' => today(),
            'issue' => 'Cannot repair',
            'status' => 'in_progress',
            'recorded_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->put(route('repairs.update', $repair), [
            'report_date' => today()->toDateString(),
            'issue' => 'Cannot repair',
            'status' => 'unrepairable',
            'cost' => '100',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('repairs', [
            'id' => $repair->id,
            'status' => 'unrepairable',
        ]);
        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'status' => 'unrepairable',
        ]);
    }

    private function createLabAndAdmin(): array
    {
        $lab = Lab::create([
            'code' => 'UNR',
            'name' => 'Unrepairable Lab',
            'slug' => 'unrepairable-lab',
        ]);
        $admin = User::create([
            'name' => 'Test Admin',
            'employee_id' => 'UNR-ADMIN',
            'password' => 'password',
            'role' => 'admin',
            'lab_id' => $lab->id,
        ]);

        return [$lab, $admin];
    }

    private function createEquipment(Lab $lab, string $status): Equipment
    {
        return Equipment::create([
            'asset_code' => 'UNR-'.Equipment::count(),
            'name' => 'Test Equipment',
            'lab_id' => $lab->id,
            'status' => $status,
        ]);
    }
}
