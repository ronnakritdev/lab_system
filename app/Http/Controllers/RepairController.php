<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Repair;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RepairController extends Controller
{
    public function store(Request $request, Equipment $equipment)
    {
        $this->authorizeLab($equipment->lab_id);

        $data = $request->validate([
            'report_date' => 'required|date',
            'issue' => 'required|string|max:2000',
            'action_taken' => 'nullable|string|max:2000',
            'vendor' => 'nullable|string|max:150',
            'cost' => 'nullable|numeric|min:0',
            'fixed_date' => 'nullable|date',
            'status' => ['required', Rule::in(array_keys(Repair::STATUSES))],
        ]);

        $equipment->repairs()->create($data + ['recorded_by' => auth()->id()]);

        if ($data['status'] === 'unrepairable') {
            $equipment->update(['status' => 'unrepairable']);
        } elseif ($request->boolean('set_repair_status')) {
            $equipment->update(['status' => 'repair']);
        }

        return back()->with('success', 'บันทึกประวัติการซ่อมแล้ว');
    }

    public function update(Request $request, Repair $repair)
    {
        $this->authorizeLab($repair->equipment->lab_id);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Repair::STATUSES))],
            'fixed_date' => 'nullable|date',
            'cost' => 'nullable|numeric|min:0',
        ]);
        $repair->update($data);

        if ($data['status'] === 'unrepairable') {
            $repair->equipment->update(['status' => 'unrepairable']);
        } elseif ($data['status'] === 'fixed' && $request->boolean('set_available')) {
            $repair->equipment->update(['status' => 'available']);
        }

        return back()->with('success', 'อัปเดตสถานะการซ่อมแล้ว');
    }
}
