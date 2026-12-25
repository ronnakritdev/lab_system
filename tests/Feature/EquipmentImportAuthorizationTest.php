<?php

namespace Tests\Feature;

use App\Models\Lab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EquipmentImportAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_lab_admin_sees_excel_import_button(): void
    {
        [$lab, $admin] = $this->createLabAndAdmin();

        $response = $this->actingAs($admin)->get(route('equipment.index', $lab));

        $response->assertOk();
        $response->assertSee('นำเข้าจาก Excel');
    }

    public function test_regular_user_does_not_see_excel_import_button(): void
    {
        [$lab] = $this->createLabAndAdmin();
        $user = User::create([
            'name' => 'Regular User',
            'employee_id' => 'REGULAR-USER',
            'password' => 'password',
            'role' => 'user',
            'lab_id' => $lab->id,
        ]);

        $response = $this->actingAs($user)->get(route('equipment.index', $lab));

        $response->assertOk();
        $response->assertDontSee('นำเข้าจาก Excel');
    }

    public function test_admin_of_another_lab_does_not_see_excel_import_button(): void
    {
        [$lab] = $this->createLabAndAdmin();
        $otherLab = Lab::create([
            'code' => 'OTHER',
            'name' => 'Other Lab',
            'slug' => 'other-lab',
        ]);
        $otherAdmin = User::create([
            'name' => 'Other Lab Admin',
            'employee_id' => 'OTHER-ADMIN',
            'password' => 'password',
            'role' => 'admin',
            'lab_id' => $otherLab->id,
        ]);

        $response = $this->actingAs($otherAdmin)->get(route('equipment.index', $lab));

        $response->assertOk();
        $response->assertDontSee('นำเข้าจาก Excel');
    }

    public function test_regular_user_cannot_post_excel_import(): void
    {
        [$lab] = $this->createLabAndAdmin();
        $user = User::create([
            'name' => 'Regular User',
            'employee_id' => 'REGULAR-IMPORT',
            'password' => 'password',
            'role' => 'user',
            'lab_id' => $lab->id,
        ]);

        $response = $this->actingAs($user)->post(route('equipment.import', $lab), [
            'file' => UploadedFile::fake()->create(
                'equipment.xlsx',
                100,
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ),
        ]);

        $response->assertForbidden();
    }

    public function test_admin_of_another_lab_cannot_post_excel_import(): void
    {
        [$lab] = $this->createLabAndAdmin();
        $otherLab = Lab::create([
            'code' => 'OTHER',
            'name' => 'Other Lab',
            'slug' => 'other-lab',
        ]);
        $otherAdmin = User::create([
            'name' => 'Other Lab Admin',
            'employee_id' => 'OTHER-IMPORT',
            'password' => 'password',
            'role' => 'admin',
            'lab_id' => $otherLab->id,
        ]);

        $response = $this->actingAs($otherAdmin)->post(route('equipment.import', $lab), [
            'file' => UploadedFile::fake()->create(
                'equipment.xlsx',
                100,
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ),
        ]);

        $response->assertForbidden();
    }

    /**
     * @return array{Lab, User}
     */
    private function createLabAndAdmin(): array
    {
        $lab = Lab::create([
            'code' => 'IMPORT',
            'name' => 'Import Lab',
            'slug' => 'import-lab',
        ]);
        $admin = User::create([
            'name' => 'Import Lab Admin',
            'employee_id' => 'IMPORT-ADMIN',
            'password' => 'password',
            'role' => 'admin',
            'lab_id' => $lab->id,
        ]);

        return [$lab, $admin];
    }
}
