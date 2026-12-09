<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentCalibrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_equipment_defaults_to_not_requiring_calibration(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();

        $response = $this->actingAs($admin)->get(route('equipment.create', $lab));

        $response->assertOk();
        $this->assertSame(
            1,
            preg_match('/<input type="radio" name="needs_calibration" value="0"[^>]*checked/', $response->getContent()),
        );
    }

    public function test_equipment_can_be_saved_without_calibration_with_zero_interval_and_past_dates(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();

        $response = $this->actingAs($admin)->post(route('equipment.store', $lab), [
            'asset_code' => 'TEST-001',
            'name' => 'Test Equipment',
            'status' => 'available',
            'needs_calibration' => '0',
            'calibration_interval_months' => '0',
            'last_calibration_date' => '2020-01-15',
            'next_calibration_date' => '2020-01-15',
        ]);

        $response->assertRedirect(route('equipment.index', $lab));
        $this->assertDatabaseHas('equipment', [
            'asset_code' => 'TEST-001',
            'needs_calibration' => 0,
            'calibration_interval_months' => 0,
        ]);
        $equipment = Equipment::where('asset_code', 'TEST-001')->firstOrFail();
        $this->assertSame('2020-01-15', $equipment->last_calibration_date->toDateString());
        $this->assertSame('2020-01-15', $equipment->next_calibration_date->toDateString());
    }

    public function test_equipment_can_be_saved_with_calibration_and_zero_interval(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();

        $response = $this->actingAs($admin)->post(route('equipment.store', $lab), [
            'asset_code' => 'TEST-002',
            'name' => 'Calibrated Equipment',
            'status' => 'available',
            'needs_calibration' => '1',
            'calibration_interval_months' => '0',
            'last_calibration_date' => '2020-01-15',
        ]);

        $response->assertRedirect(route('equipment.index', $lab));
        $this->assertDatabaseHas('equipment', [
            'asset_code' => 'TEST-002',
            'needs_calibration' => 1,
            'calibration_interval_months' => 0,
        ]);
        $equipment = Equipment::where('asset_code', 'TEST-002')->firstOrFail();
        $this->assertSame('2020-01-15', $equipment->last_calibration_date->toDateString());
    }

    public function test_calibration_choice_and_interval_are_required(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();

        $response = $this->actingAs($admin)->post(route('equipment.store', $lab), [
            'asset_code' => 'TEST-003',
            'name' => 'Test Equipment',
            'status' => 'available',
        ]);

        $response->assertSessionHasErrors(['needs_calibration', 'calibration_interval_months']);
        $this->assertDatabaseMissing('equipment', ['asset_code' => 'TEST-003']);
    }

    public function test_negative_calibration_interval_is_rejected(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();

        $response = $this->actingAs($admin)->post(route('equipment.store', $lab), [
            'asset_code' => 'TEST-004',
            'name' => 'Test Equipment',
            'status' => 'available',
            'needs_calibration' => '0',
            'calibration_interval_months' => '-1',
        ]);

        $response->assertSessionHasErrors('calibration_interval_months');
        $this->assertDatabaseMissing('equipment', ['asset_code' => 'TEST-004']);
    }

    /**
     * @return array{Lab, User}
     */
    private function createLabAndAdmin(): array
    {
        $lab = Lab::create([
            'code' => 'TEST',
            'name' => 'Test Lab',
            'slug' => 'test-lab',
        ]);
        $admin = User::create([
            'name' => 'Test Admin',
            'employee_id' => 'TEST-ADMIN',
            'password' => 'password',
            'role' => 'admin',
            'lab_id' => $lab->id,
        ]);

        return [$lab, $admin];
    }
}
