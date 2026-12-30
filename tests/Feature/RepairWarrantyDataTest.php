<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepairWarrantyDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_repair_notice_saves_issue_and_defaults(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();
        $equipment = $this->createEquipment($lab);

        $response = $this->actingAs($admin)->post(route('repairs.store', $equipment), [
            'issue' => 'Test issue',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('repairs', [
            'equipment_id' => $equipment->id,
            'issue' => 'Test issue',
            'report_date' => today()->startOfDay()->toDateTimeString(),
            'status' => 'reported',
        ]);
    }

    public function test_updating_repair_saves_warranty_data(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();
        $equipment = $this->createEquipment($lab);
        $repair = $equipment->repairs()->create([
            'report_date' => today(),
            'issue' => 'Test issue',
            'status' => 'fixed',
            'recorded_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->put(route('repairs.update', $repair), [
            'report_date' => today()->toDateString(),
            'issue' => 'Test issue',
            'status' => 'fixed',
            'warranty_data' => 'รับประกัน 1 ปี',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('repairs', [
            'id' => $repair->id,
            'warranty_data' => 'รับประกัน 1 ปี',
        ]);
    }

    private function createLabAndAdmin(): array
    {
        $lab = Lab::create([
            'code' => 'RWD',
            'name' => 'Repair Warranty Lab',
            'slug' => 'repair-warranty-lab',
        ]);
        $admin = User::create([
            'name' => 'Warranty Admin',
            'employee_id' => 'RWD-ADMIN',
            'password' => 'password',
            'role' => 'admin',
            'lab_id' => $lab->id,
        ]);

        return [$lab, $admin];
    }

    private function createEquipment(Lab $lab): Equipment
    {
        return Equipment::create([
            'asset_code' => 'RWD-'.Equipment::count(),
            'name' => 'Test Equipment',
            'lab_id' => $lab->id,
            'status' => 'available',
        ]);
    }
}
