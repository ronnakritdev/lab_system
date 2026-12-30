<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepairStartFixDateTest extends TestCase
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
            'start_fix_date' => null,
        ]);
    }

    public function test_updating_to_in_progress_sets_start_fix_date(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();
        $equipment = $this->createEquipment($lab);
        $repair = $equipment->repairs()->create([
            'report_date' => today(),
            'issue' => 'Test issue',
            'status' => 'reported',
            'recorded_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->put(route('repairs.update', $repair), [
            'report_date' => today()->toDateString(),
            'issue' => 'Test issue',
            'status' => 'in_progress',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('repairs', [
            'id' => $repair->id,
            'status' => 'in_progress',
            'start_fix_date' => today()->toDateString(),
        ]);
    }

    private function createLabAndAdmin(): array
    {
        $lab = Lab::create([
            'code' => 'RSD',
            'name' => 'Repair Start Date Lab',
            'slug' => 'repair-start-date-lab',
        ]);
        $admin = User::create([
            'name' => 'Repair Admin',
            'employee_id' => 'RSD-ADMIN',
            'password' => 'password',
            'role' => 'admin',
            'lab_id' => $lab->id,
        ]);

        return [$lab, $admin];
    }

    private function createEquipment(Lab $lab): Equipment
    {
        return Equipment::create([
            'asset_code' => 'RSD-'.Equipment::count(),
            'name' => 'Test Equipment',
            'lab_id' => $lab->id,
            'status' => 'available',
        ]);
    }
}
