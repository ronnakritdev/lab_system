<?php

namespace Tests\Feature;

use App\Models\Borrowing;
use App\Models\Equipment;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MultipleResponsibleApproverTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_store_up_to_three_responsible_users(): void
    {
        [$lab, $admins] = $this->createLabAndAdmins();

        $response = $this->actingAs($admins[0])->post(route('equipment.store', $lab), [
            'asset_code' => 'MULTI-001',
            'name' => 'Multiple Responsible Equipment',
            'responsible_id1' => $admins[0]->id,
            'responsible_id2' => $admins[1]->id,
            'responsible_id3' => $admins[2]->id,
            'status' => 'available',
            'needs_calibration' => 0,
            'calibration_interval_months' => 0,
            'calibration_remind_days' => 30,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('equipment', [
            'asset_code' => 'MULTI-001',
            'responsible_id1' => $admins[0]->id,
            'responsible_id2' => $admins[1]->id,
            'responsible_id3' => $admins[2]->id,
        ]);
    }

    public function test_borrower_must_choose_one_of_the_equipment_responsible_users(): void
    {
        [$lab, $admins] = $this->createLabAndAdmins();
        $equipment = $this->createEquipment($lab, $admins);
        $borrower = $this->createBorrower($lab);
        Mail::fake();

        $validResponse = $this->actingAs($borrower)->post(route('borrowings.store', $equipment), [
            'start_at' => now()->addDay()->format('Y-m-d H:i'),
            'end_at' => now()->addDays(2)->format('Y-m-d H:i'),
            'purpose' => 'ทดสอบเครื่องมือ',
            'approver_id' => $admins[1]->id,
        ]);

        $validResponse->assertRedirect();
        $this->assertDatabaseHas('borrowings', [
            'equipment_id' => $equipment->id,
            'user_id' => $borrower->id,
            'approver_id' => $admins[1]->id,
        ]);

        $invalidResponse = $this->actingAs($borrower)->post(route('borrowings.store', $equipment), [
            'start_at' => now()->addDays(5)->format('Y-m-d H:i'),
            'end_at' => now()->addDays(6)->format('Y-m-d H:i'),
            'purpose' => 'ทดสอบผู้อนุมัติที่ไม่ใช่ผู้รับผิดชอบ',
            'approver_id' => $borrower->id,
        ]);

        $invalidResponse->assertSessionHasErrors('approver_id');

        $this->actingAs($borrower)
            ->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee('เลือกผู้อนุมัติ 1 คน *')
            ->assertSee($admins[0]->name)
            ->assertSee($admins[1]->name)
            ->assertSee($admins[2]->name);
    }

    public function test_only_the_selected_approver_can_approve_the_borrowing(): void
    {
        [$lab, $admins] = $this->createLabAndAdmins();
        $equipment = $this->createEquipment($lab, $admins);
        $borrower = $this->createBorrower($lab);
        $borrowing = Borrowing::create([
            'equipment_id' => $equipment->id,
            'user_id' => $borrower->id,
            'start_at' => now()->addDay(),
            'end_at' => now()->addDays(2),
            'purpose' => 'ทดสอบสิทธิอนุมัติ',
            'status' => 'pending',
            'approver_id' => $admins[1]->id,
            'borrow_no' => 'BR-TEST-001',
        ]);

        $response = $this->actingAs($admins[0])->post(route('borrowings.approve', $borrowing));

        $response->assertForbidden();
        $this->assertDatabaseHas('borrowings', [
            'id' => $borrowing->id,
            'status' => 'pending',
        ]);
    }

    public function test_only_the_approving_admin_can_pickup_and_return(): void
    {
        [$lab, $admins] = $this->createLabAndAdmins();
        $equipment = $this->createEquipment($lab, $admins);
        $borrower = $this->createBorrower($lab);
        $borrowing = Borrowing::create([
            'equipment_id' => $equipment->id,
            'user_id' => $borrower->id,
            'start_at' => now()->addDay(),
            'end_at' => now()->addDays(2),
            'purpose' => 'ทดสอบสิทธิส่งมอบและรับคืน',
            'status' => 'approved',
            'approver_id' => $admins[1]->id,
            'approved_by' => $admins[1]->id,
            'approved_at' => now(),
            'borrow_no' => 'BR-TEST-002',
        ]);

        $this->actingAs($admins[0])
            ->post(route('borrowings.pickup', $borrowing))
            ->assertForbidden();

        $this->actingAs($admins[1])
            ->post(route('borrowings.pickup', $borrowing))
            ->assertRedirect();

        $this->assertDatabaseHas('borrowings', [
            'id' => $borrowing->id,
            'status' => 'borrowed',
            'handed_over_by' => $admins[1]->id,
        ]);

        $this->actingAs($admins[0])
            ->post(route('borrowings.return', $borrowing), ['return_condition' => 'normal'])
            ->assertForbidden();

        $this->actingAs($admins[1])
            ->post(route('borrowings.return', $borrowing), ['return_condition' => 'normal'])
            ->assertRedirect();

        $this->assertDatabaseHas('borrowings', [
            'id' => $borrowing->id,
            'status' => 'returned',
            'received_back_by' => $admins[1]->id,
        ]);
    }

    public function test_other_admin_cannot_see_pickup_or_return_buttons(): void
    {
        [$lab, $admins] = $this->createLabAndAdmins();
        $equipment = $this->createEquipment($lab, $admins);
        $borrower = $this->createBorrower($lab);
        $approved = Borrowing::create([
            'equipment_id' => $equipment->id,
            'user_id' => $borrower->id,
            'start_at' => now()->addDay(),
            'end_at' => now()->addDays(2),
            'purpose' => 'รายการรอส่งมอบ',
            'status' => 'approved',
            'approver_id' => $admins[1]->id,
            'approved_by' => $admins[1]->id,
            'approved_at' => now(),
            'borrow_no' => 'BR-TEST-003',
        ]);
        $borrowed = Borrowing::create([
            'equipment_id' => $equipment->id,
            'user_id' => $borrower->id,
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(6),
            'purpose' => 'รายการรอรับคืน',
            'status' => 'borrowed',
            'approver_id' => $admins[1]->id,
            'approved_by' => $admins[1]->id,
            'approved_at' => now(),
            'borrow_no' => 'BR-TEST-004',
        ]);

        $this->actingAs($admins[0])
            ->get(route('equipment.index', $lab))
            ->assertOk()
            ->assertDontSee('action="'.route('borrowings.pickup', $approved).'"', false)
            ->assertDontSee('action="'.route('borrowings.return', $borrowed).'"', false);

        $this->actingAs($admins[1])
            ->get(route('equipment.index', $lab))
            ->assertOk()
            ->assertSee('action="'.route('borrowings.pickup', $approved).'"', false)
            ->assertSee('action="'.route('borrowings.return', $borrowed).'"', false);
    }

    public function test_equipment_actions_are_only_available_on_the_detail_page(): void
    {
        [$lab, $admins] = $this->createLabAndAdmins();
        $equipment = $this->createEquipment($lab, $admins);

        $this->actingAs($admins[0])
            ->get(route('equipment.index', $lab))
            ->assertOk()
            ->assertDontSee('จัดการ')
            ->assertDontSee('ยืมเครื่องมือ')
            ->assertDontSee('>Edit<', false)
            ->assertDontSee('ดาวน์โหลด QR');

        $this->actingAs($admins[0])
            ->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee('ขอยืมเครื่องมือ')
            ->assertSee('Edit')
            ->assertSee('ดาวน์โหลด QR');
    }

    public function test_single_responsible_user_is_used_as_the_approver_automatically(): void
    {
        [$lab, $admins] = $this->createLabAndAdmins();
        $equipment = Equipment::create([
            'asset_code' => 'SINGLE-EQUIPMENT',
            'name' => 'Single Responsible Equipment',
            'lab_id' => $lab->id,
            'responsible_id1' => $admins[0]->id,
            'status' => 'available',
            'needs_calibration' => false,
            'calibration_interval_months' => 0,
            'calibration_remind_days' => 30,
        ]);
        $borrower = $this->createBorrower($lab);
        Mail::fake();

        $response = $this->actingAs($borrower)->post(route('borrowings.store', $equipment), [
            'start_at' => now()->addDay()->format('Y-m-d H:i'),
            'end_at' => now()->addDays(2)->format('Y-m-d H:i'),
            'purpose' => 'ทดสอบผู้อนุมัติคนเดียว',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('borrowings', [
            'equipment_id' => $equipment->id,
            'user_id' => $borrower->id,
            'approver_id' => $admins[0]->id,
        ]);

        $this->actingAs($borrower)
            ->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee('ผู้อนุมัติ:')
            ->assertSee($admins[0]->name);
    }

    /**
     * @return array{Lab, array<int, User>}
     */
    private function createLabAndAdmins(): array
    {
        $lab = Lab::create([
            'code' => 'MULTI',
            'name' => 'Multi Responsible Lab',
            'slug' => 'multi-responsible-lab',
        ]);

        $admins = [];
        for ($index = 1; $index <= 3; $index++) {
            $admins[] = User::create([
                'name' => "Responsible {$index}",
                'employee_id' => "RESP-{$index}",
                'email' => "responsible{$index}@example.com",
                'password' => 'password',
                'role' => 'admin',
                'lab_id' => $lab->id,
            ]);
        }

        return [$lab, $admins];
    }

    private function createEquipment(Lab $lab, array $admins): Equipment
    {
        return Equipment::create([
            'asset_code' => 'MULTI-EQUIPMENT',
            'name' => 'Multi Responsible Equipment',
            'lab_id' => $lab->id,
            'responsible_id1' => $admins[0]->id,
            'responsible_id2' => $admins[1]->id,
            'responsible_id3' => $admins[2]->id,
            'status' => 'available',
            'needs_calibration' => false,
            'calibration_interval_months' => 0,
            'calibration_remind_days' => 30,
        ]);
    }

    private function createBorrower(Lab $lab): User
    {
        return User::create([
            'name' => 'Borrower',
            'employee_id' => 'BORROWER',
            'email' => 'borrower@example.com',
            'password' => 'password',
            'role' => 'user',
            'lab_id' => $lab->id,
        ]);
    }
}
