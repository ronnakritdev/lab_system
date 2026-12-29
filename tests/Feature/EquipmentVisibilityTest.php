<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_equipment_defaults_to_visible(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();

        $response = $this->actingAs($admin)->post(route('equipment.store', $lab), [
            'asset_code' => 'VISIBILITY-001',
            'name' => 'Visible Equipment',
            'status' => 'available',
            'needs_calibration' => '0',
            'calibration_interval_months' => '0',
        ]);

        $response->assertRedirect(route('equipment.index', $lab));
        $this->assertDatabaseHas('equipment', [
            'asset_code' => 'VISIBILITY-001',
            'hide' => 0,
        ]);
    }

    public function test_admin_can_hide_and_unhide_equipment(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();
        $equipment = $this->createEquipment($lab, responsibleId: $admin->id);

        $this->actingAs($admin)
            ->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee('action="'.route('equipment.toggle-hide', $equipment).'"', false);

        $hideResponse = $this->actingAs($admin)->post(route('equipment.toggle-hide', $equipment));

        $hideResponse->assertRedirect();
        $this->assertDatabaseHas('equipment', ['id' => $equipment->id, 'hide' => 1]);

        $unhideResponse = $this->actingAs($admin)->post(route('equipment.toggle-hide', $equipment));

        $unhideResponse->assertRedirect();
        $this->assertDatabaseHas('equipment', ['id' => $equipment->id, 'hide' => 0]);
    }

    public function test_regular_user_does_not_see_hidden_equipment_and_hidden_detail_returns_not_found(): void
    {
        [$lab] = $this->createLabAndAdmin();
        $visible = $this->createEquipment($lab, 'VISIBLE-001', 'Visible Equipment');
        $hidden = $this->createEquipment($lab, 'HIDDEN-001', 'Hidden Equipment', true);
        $user = User::create([
            'name' => 'Regular User',
            'employee_id' => 'VISIBILITY-USER',
            'password' => 'password',
            'role' => 'user',
            'lab_id' => $lab->id,
        ]);

        $indexResponse = $this->actingAs($user)->get(route('equipment.index', $lab));

        $indexResponse->assertOk();
        $indexResponse->assertSee($visible->name);
        $indexResponse->assertDontSee($hidden->name);

        $this->actingAs($user)
            ->get(route('equipment.show', $hidden))
            ->assertNotFound();
    }

    public function test_admin_sees_hidden_equipment_and_toggle_buttons(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();
        $visible = $this->createEquipment($lab, 'VISIBLE-002', 'Visible Equipment', responsibleId: $admin->id);
        $hidden = $this->createEquipment($lab, 'HIDDEN-002', 'Hidden Equipment', true, $admin->id);

        $response = $this->actingAs($admin)->get(route('equipment.index', $lab));

        $response->assertOk();
        $response->assertSee($visible->name);
        $response->assertSee($hidden->name);
        $response->assertSee('Hide');
        $response->assertSee('Unhide');
    }

    public function test_admin_of_another_lab_cannot_toggle_visibility(): void
    {
        [$lab] = $this->createLabAndAdmin();
        $equipment = $this->createEquipment($lab);
        $otherLab = Lab::create([
            'code' => 'OTHER-VIS',
            'name' => 'Other Visibility Lab',
            'slug' => 'other-visibility-lab',
        ]);
        $otherAdmin = User::create([
            'name' => 'Other Admin',
            'employee_id' => 'OTHER-VIS-ADMIN',
            'password' => 'password',
            'role' => 'admin',
            'lab_id' => $otherLab->id,
        ]);

        $response = $this->actingAs($otherAdmin)->post(route('equipment.toggle-hide', $equipment));

        $response->assertForbidden();
        $this->assertDatabaseHas('equipment', ['id' => $equipment->id, 'hide' => 0]);
    }

    public function test_same_lab_non_responsible_admin_cannot_see_or_use_toggle_hide(): void
    {
        [$lab, $responsible] = $this->createLabAndAdmin();
        $equipment = $this->createEquipment($lab, responsibleId: $responsible->id);
        $otherAdmin = User::create([
            'name' => 'Other Admin',
            'employee_id' => 'OTHER-ADMIN',
            'password' => 'password',
            'role' => 'admin',
            'lab_id' => $lab->id,
        ]);

        $this->actingAs($otherAdmin)
            ->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertDontSee('action="'.route('equipment.toggle-hide', $equipment).'"', false);

        $this->actingAs($otherAdmin)
            ->post(route('equipment.toggle-hide', $equipment))
            ->assertForbidden();
    }

    private function createLabAndAdmin(): array
    {
        $lab = Lab::create([
            'code' => 'VIS',
            'name' => 'Visibility Lab',
            'slug' => 'visibility-lab',
        ]);
        $admin = User::create([
            'name' => 'Visibility Admin',
            'employee_id' => 'VIS-ADMIN',
            'password' => 'password',
            'role' => 'admin',
            'lab_id' => $lab->id,
        ]);

        return [$lab, $admin];
    }

    private function createEquipment(
        Lab $lab,
        string $assetCode = 'VISIBILITY-EXISTING',
        string $name = 'Existing Equipment',
        bool $hide = false,
        ?int $responsibleId = null,
    ): Equipment {
        return Equipment::create([
            'asset_code' => $assetCode,
            'name' => $name,
            'lab_id' => $lab->id,
            'status' => 'available',
            'hide' => $hide,
            'responsible_id1' => $responsibleId,
        ]);
    }
}
