<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepairLatestStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_latest_repair_fixed_makes_equipment_available_and_borrowable(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();
        $equipment = $this->createEquipment($lab, 'repair');
        $equipment->repairs()->create([
            'report_date' => today(),
            'issue' => 'Older issue',
            'status' => 'reported',
            'recorded_by' => $admin->id,
        ]);
        $latestRepair = $equipment->repairs()->create([
            'report_date' => today(),
            'issue' => 'Latest issue',
            'status' => 'reported',
            'recorded_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->put(route('repairs.update', $latestRepair), [
            'report_date' => today()->toDateString(),
            'issue' => 'Latest issue',
            'status' => 'fixed',
        ]);

        $response->assertRedirect();
        $equipment->refresh();
        $this->assertSame('available', $equipment->status);
        $this->assertTrue($equipment->canBeRequested());
    }

    public function test_older_repair_fixed_does_not_change_equipment_when_latest_is_not_fixed(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();
        $equipment = $this->createEquipment($lab, 'repair');
        $olderRepair = $equipment->repairs()->create([
            'report_date' => today(),
            'issue' => 'Older issue',
            'status' => 'reported',
            'recorded_by' => $admin->id,
        ]);
        $equipment->repairs()->create([
            'report_date' => today(),
            'issue' => 'Latest issue',
            'status' => 'reported',
            'recorded_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->put(route('repairs.update', $olderRepair), [
            'report_date' => today()->toDateString(),
            'issue' => 'Older issue',
            'status' => 'fixed',
        ]);

        $response->assertRedirect();
        $equipment->refresh();
        $this->assertSame('repair', $equipment->status);
        $this->assertFalse($equipment->canBeRequested());
    }

    private function createLabAndAdmin(): array
    {
        $lab = Lab::create([
            'code' => 'RLS',
            'name' => 'Repair Latest Status Lab',
            'slug' => 'repair-latest-status-lab',
        ]);
        $admin = User::create([
            'name' => 'Latest Status Admin',
            'employee_id' => 'RLS-ADMIN',
            'password' => 'password',
            'role' => 'admin',
            'lab_id' => $lab->id,
        ]);

        return [$lab, $admin];
    }

    private function createEquipment(Lab $lab, string $status): Equipment
    {
        return Equipment::create([
            'asset_code' => 'RLS-'.Equipment::count(),
            'name' => 'Test Equipment',
            'lab_id' => $lab->id,
            'status' => $status,
        ]);
    }
}
