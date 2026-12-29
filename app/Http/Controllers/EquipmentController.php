<?php

namespace App\Http\Controllers;

use App\Imports\EquipmentImport;
use App\Models\Borrowing;
use App\Models\Equipment;
use App\Models\Lab;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class EquipmentController extends Controller
{
    public function import(Request $request, Lab $lab)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:10240']);

        $this->authorizeLab($lab->id);
        $import = new EquipmentImport($request->user()?->id, $lab->id);
        Excel::import($import, $request->file('file'));

        $msg = "นำเข้าสำเร็จ {$import->imported} รายการ";

        return back()->with('success', $msg)
            ->with('error', $import->errors ? implode(' | ', $import->errors) : null);
    }

    public function index(Request $request, Lab $lab)
    {
        $query = $lab->equipment()->with(['responsible1', 'responsible2', 'responsible3']);
        $isLabAdmin = (bool) $request->user()?->isAdminOfLab($lab->id);

        if (! $isLabAdmin) {
            $query->where('hide', false);
        }

        // ค้นหาชื่อเครื่องมือ / รหัส / ชื่อผู้ดูแล
        if ($q = trim((string) $request->input('q'))) {
            $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('asset_code', 'like', "%{$q}%")
                ->orWhereHas('responsible1', fn ($r) => $r->where('name', 'like', "%{$q}%"))
                ->orWhereHas('responsible2', fn ($r) => $r->where('name', 'like', "%{$q}%"))
                ->orWhereHas('responsible3', fn ($r) => $r->where('name', 'like', "%{$q}%")));
        }
        // กรองตามผู้ดูแล
        if ($responsible = $request->input('responsible')) {
            $query->where(function ($where) use ($responsible) {
                $where->where('responsible_id1', $responsible)
                    ->orWhere('responsible_id2', $responsible)
                    ->orWhere('responsible_id3', $responsible);
            });
        }

        $equipment = $query->orderBy('asset_code')->paginate(20)->withQueryString();
        $admins = $lab->admins()->orderBy('name')->get();

        $requests = $isLabAdmin
            ? Borrowing::with(['equipment', 'user'])
                ->whereHas('equipment', fn ($e) => $e->where('lab_id', $lab->id))
                ->whereIn('status', ['pending', 'approved', 'borrowed'])
                ->orderBy('start_at')->get()
            : collect();

        return view('equipment.index', compact('lab', 'equipment', 'admins', 'isLabAdmin', 'requests'));
    }

    public function create(Lab $lab)
    {
        $this->authorizeLab($lab->id);
        $equipment = new Equipment([
            'status' => 'available',
            'hide' => false,
            'needs_calibration' => false,
            'calibration_remind_days' => 30,
        ]);

        return view('equipment.form', ['lab' => $lab, 'equipment' => $equipment, 'admins' => $lab->admins]);
    }

    public function store(Request $request, Lab $lab)
    {
        $this->authorizeLab($lab->id);
        $data = $this->fillCalibration($this->validated($request));
        $data['lab_id'] = $lab->id;
        $data['hide'] = false;

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('equipment', 'public');
        }

        Equipment::create($data);

        return redirect()->route('equipment.index', $lab)->with('success', 'เพิ่มเครื่องมือเรียบร้อยแล้ว');
    }

    public function edit(Equipment $equipment)
    {
        $this->authorizeEquipmentResponsible($equipment);
        $equipment->load('repairs.recorder', 'lab');

        return view('equipment.form', [
            'lab' => $equipment->lab, 'equipment' => $equipment, 'admins' => $equipment->lab->admins,
        ]);
    }

    public function update(Request $request, Equipment $equipment)
    {
        $this->authorizeEquipmentResponsible($equipment);
        $data = $this->fillCalibration($this->validated($request, $equipment));

        if ($request->hasFile('image')) {
            if ($equipment->image) {
                Storage::disk('public')->delete($equipment->image);
            }
            $data['image'] = $request->file('image')->store('equipment', 'public');
        }

        if ($request->hasFile('image_2')) {
            if ($equipment->image_2) {
                Storage::disk('public')->delete($equipment->image_2);
            }
            $data['image_2'] = $request->file('image_2')->store('equipment', 'public');
        }

        if ($request->hasFile('image_3')) {
            if ($equipment->image_3) {
                Storage::disk('public')->delete($equipment->image_3);
            }
            $data['image_3'] = $request->file('image_3')->store('equipment', 'public');
        }

        if ($request->hasFile('image_4')) {
            if ($equipment->image_4) {
                Storage::disk('public')->delete($equipment->image_4);
            }
            $data['image_4'] = $request->file('image_4')->store('equipment', 'public');
        }

        // ถ้าเปลี่ยนวันครบกำหนดสอบเทียบ ให้เริ่มนับการแจ้งเตือนใหม่
        if ($equipment->next_calibration_date?->toDateString() !== ($data['next_calibration_date'] ?? null)) {
            $data['calibration_notified_at'] = null;
        }

        $equipment->update($data);

        return redirect()->route('equipment.index', $equipment->lab)->with('success', 'บันทึกการแก้ไขเรียบร้อยแล้ว');
    }

    public function toggleVisibility(Equipment $equipment)
    {
        $this->authorizeEquipmentResponsible($equipment);
        $equipment->update(['hide' => ! $equipment->hide]);

        $message = $equipment->hide ? 'ซ่อนเครื่องมือเรียบร้อยแล้ว' : 'ยกเลิกการซ่อนเครื่องมือเรียบร้อยแล้ว';

        return back()->with('success', $message);
    }

    private function validated(Request $request, ?Equipment $equipment = null): array
    {
        $data = $request->validate([
            'asset_code' => ['required', 'string', 'max:50', Rule::unique('equipment', 'asset_code')->ignore($equipment?->id)],
            'name' => 'required|string|max:255',
            'responsible_id1' => 'nullable|exists:users,id',
            'responsible_id2' => ['nullable', 'exists:users,id', 'different:responsible_id1'],
            'responsible_id3' => ['nullable', 'exists:users,id', 'different:responsible_id1', 'different:responsible_id2'],
            'brand' => 'nullable|string|max:150',
            'model' => 'nullable|string|max:150',
            'serial_no' => 'nullable|string|max:150',
            'location' => 'nullable|string|max:150',
            'status' => ['required', Rule::in(array_keys(Equipment::STATUSES))],
            'description' => 'nullable|string',
            // 'price'          => 'nullable|numeric|min:0',
            'acquired_date' => 'nullable|date',
            'needs_calibration' => 'required|boolean',
            'calibration_interval_months' => 'required|integer|min:0|max:120',
            'last_calibration_date' => 'nullable|date',
            'next_calibration_date' => 'nullable|date',
            'calibration_remind_days' => 'nullable|integer|min:1|max:365',
            'note' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'image_2' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'image_3' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'image_4' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        unset($data['image']);
        $data['needs_calibration'] = $request->boolean('needs_calibration');
        $data['calibration_remind_days'] = $data['calibration_remind_days'] ?? 30;

        return $data;
    }

    // ถ้าไม่ได้กรอกวันครบกำหนด ให้คำนวณจากวันสอบเทียบล่าสุด + รอบ (เดือน)
    private function fillCalibration(array $data): array
    {
        if ($data['needs_calibration'] && empty($data['next_calibration_date'])
            && ! empty($data['last_calibration_date']) && ! empty($data['calibration_interval_months'])) {
            $data['next_calibration_date'] = Carbon::parse($data['last_calibration_date'])
                ->addMonthsNoOverflow((int) $data['calibration_interval_months'])->toDateString();
        }

        return $data;
    }

    public function show(Request $request, Equipment $equipment)
    {
        $equipment->load('lab', 'responsible1', 'responsible2', 'responsible3', 'repairs');
        $isLabAdmin = (bool) $request->user()?->isAdminOfLab($equipment->lab_id);
        $user = $request->user();
        $canEditEquipment = $user !== null
            && $user->isAdminOfLab($equipment->lab_id)
            && in_array((int) $user->id, $equipment->responsibleIds(), true);

        abort_if(! $isLabAdmin && $equipment->hide, 404);

        // ช่วงเวลาที่ถูกจองหรือยืมอยู่ (ไม่แสดงชื่อผู้ยืม)
        $upcoming = $equipment->borrowings()
            ->whereIn('status', ['approved', 'borrowed'])
            ->where('end_at', '>=', now())
            ->orderBy('start_at')->get(['start_at', 'end_at', 'status']);

        // ===== เพิ่มใหม่: ผู้ยืมล่าสุด (ให้เฉพาะ Admin ของห้องเห็น) =====

        $latestBorrowing = null;
        if ($isLabAdmin) {
            $latestBorrowing = $equipment->borrowings()
                ->with('user')
                ->whereIn('status', ['approved', 'borrowed', 'returned'])
                ->latest('start_at')   // เรียงจากวันที่เริ่มยืมล่าสุด
                ->first();
        }

        return view('equipment.show', compact('equipment', 'isLabAdmin', 'canEditEquipment', 'upcoming', 'latestBorrowing'));
    }

    private function authorizeEquipmentResponsible(Equipment $equipment): void
    {
        $user = auth()->user();

        abort_unless(
            $user !== null
                && $user->isAdminOfLab($equipment->lab_id)
                && in_array((int) $user->id, $equipment->responsibleIds(), true),
            403,
            'เฉพาะผู้รับผิดชอบเครื่องมือเท่านั้น'
        );
    }
}
