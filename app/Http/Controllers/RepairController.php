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
            'issue' => 'required|string|max:2000',
        ]);

        $equipment->repairs()->create($data + [
            'report_date' => today()->toDateString(),
            'status' => 'reported',
            'recorded_by' => auth()->id(),
        ]);

        return back()->with('success', 'บันทึกใบแจ้งซ่อมแล้ว');
    }

    public function update(Request $request, Repair $repair)
    {
        $this->authorizeLab($repair->equipment->lab_id);

        $data = $request->validate([
            'report_date' => 'required|date',
            'issue' => 'required|string|max:2000',
            'start_fix_date' => 'nullable|date',
            'vendor' => 'nullable|string|max:150',
            'fixed_date' => 'nullable|date',
            'action_taken' => 'nullable|string|max:2000',
            'cost' => 'nullable|numeric|min:0',
            'warranty_data' => 'nullable|string',
            'status' => ['required', Rule::in(array_keys(Repair::STATUSES))],
        ]);
        if (
            $data['status'] === 'in_progress'
            && ($repair->status !== 'in_progress' || ! $repair->start_fix_date)
            && ! ($data['start_fix_date'] ?? null)
        ) {
            $data['start_fix_date'] = today()->toDateString();
        }

        $repair->update($data);

        $latestRepairStatus = $repair->equipment->repairs()
            ->reorder()
            ->latest('id')
            ->value('status');

        if ($latestRepairStatus === 'fixed') {
            $repair->equipment->update(['status' => 'available']);
        } elseif ($data['status'] === 'unrepairable') {
            $repair->equipment->update(['status' => 'unrepairable']);
        }

        return back()->with('success', 'อัปเดตข้อมูลใบแจ้งซ่อมแล้ว');
    }
}
