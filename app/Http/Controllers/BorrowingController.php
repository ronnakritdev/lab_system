<?php

namespace App\Http\Controllers;

use App\Mail\BorrowRequestedMail; // <--- เพิ่มบรรทัดนี้
use App\Mail\BorrowResultMail;
use App\Models\Borrowing;
use App\Models\Equipment;
use App\Services\BorrowingPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BorrowingController extends Controller
{
    // 1) ขอยืม
    public function store(Request $request, Equipment $equipment)
    {
        if (! $equipment->canBeRequested()) {
            return back()->with('error', 'เครื่องมือนี้ไม่เปิดให้ยืมในขณะนี้');
        }

        $responsibleIds = $equipment->responsibleIds();
        $rules = [
            'start_at' => 'required|date|after_or_equal:today',
            'end_at' => 'required|date|after:start_at',
            'purpose' => 'required|string|max:1000',
            'approver_id' => count($responsibleIds) > 1
                ? ['required', 'integer', Rule::in($responsibleIds)]
                : ['nullable', 'integer', 'exists:users,id'],
        ];
        $data = $request->validate($rules);
        $data['approver_id'] = match (count($responsibleIds)) {
            0 => null,
            1 => $responsibleIds[0],
            default => (int) $data['approver_id'],
        };
        $data['start_at'] = Carbon::parse($data['start_at']);
        $data['end_at'] = Carbon::parse($data['end_at']);

        if ($equipment->hasOverlap($data['start_at'], $data['end_at'])) {
            return back()->withInput()->with('error', 'ช่วงเวลานี้มีผู้ยืมหรือจองแล้ว กรุณาเลือกช่วงเวลาอื่น');
        }

        $borrowing = DB::transaction(function () use ($equipment, $data) {
            $b = $equipment->borrowings()->create($data + ['user_id' => auth()->id(), 'status' => 'pending']);
            $b->update(['borrow_no' => sprintf('BR-%d-%05d', now()->year + 543, $b->id)]);

            return $b;
        });

        $mailSent = $this->notifyAdmins($borrowing);
        $notice = $mailSent
            ? "ส่งคำขอยืมเลขที่ {$borrowing->borrow_no} แล้ว กรุณารอผู้รับผิดชอบอนุมัติ"
            : "บันทึกคำขอยืมเลขที่ {$borrowing->borrow_no} แล้ว แต่ส่งอีเมลแจ้งผู้รับผิดชอบไม่สำเร็จ";

        return back()->with($mailSent ? 'success' : 'error', $notice);
    }

    // 2) อนุมัติ → สร้าง PDF
    public function approve(Borrowing $borrowing, BorrowingPdfService $pdf)
    {
        $equipment = $borrowing->equipment;
        $this->authorizeLab($equipment->lab_id);
        $this->authorizeSelectedApprover($borrowing);

        if ($borrowing->status !== 'pending') {
            return back()->with('error', 'รายการนี้ไม่อยู่ในสถานะรออนุมัติ');
        }
        if (! $equipment->canBeRequested()) {
            return back()->with('error', 'เครื่องมือนี้ไม่เปิดให้ยืมในขณะนี้');
        }
        if ($equipment->hasOverlap($borrowing->start_at, $borrowing->end_at, $borrowing->id)) {
            return back()->with('error', 'ช่วงเวลานี้ชนกับรายการที่อนุมัติแล้ว');
        }

        $borrowing->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
        $borrowing->update(['pdf_path' => $pdf->generate($borrowing)]);
        $equipment->refreshLoanStatus();

        $mailSent = $this->notifyBorrower($borrowing); // <--- เพิ่มบรรทัดนี้เพื่อส่งอีเมลแจ้งผล

        $notice = $mailSent
            ? "อนุมัติ {$borrowing->borrow_no} แล้ว และสร้างแบบฟอร์ม PDF เรียบร้อย"
            : "อนุมัติ {$borrowing->borrow_no} และสร้าง PDF เรียบร้อยแล้ว แต่ส่งอีเมลแจ้งผลไม่สำเร็จ";

        return back()->with($mailSent ? 'success' : 'error', $notice)
            ->with('pdf_url', route('borrowings.pdf', $borrowing));
    }

    public function reject(Request $request, Borrowing $borrowing)
    {
        $this->authorizeLab($borrowing->equipment->lab_id);
        $this->authorizeSelectedApprover($borrowing);
        if ($borrowing->status !== 'pending') {
            return back()->with('error', 'รายการนี้ไม่อยู่ในสถานะรออนุมัติ');
        }

        $borrowing->update([
            'status' => 'rejected',
            'reject_reason' => $request->input('reject_reason'),
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        $mailSent = $this->notifyBorrower($borrowing); // <--- เพิ่มบรรทัดนี้เพื่อส่งอีเมลแจ้งผล

        $notice = $mailSent
            ? "ไม่อนุมัติ {$borrowing->borrow_no} แล้ว"
            : "บันทึกการไม่อนุมัติ {$borrowing->borrow_no} แล้ว แต่ส่งอีเมลแจ้งผลไม่สำเร็จ";

        return back()->with($mailSent ? 'success' : 'error', $notice);
    }

    // 3) รับของ
    public function pickup(Borrowing $borrowing)
    {
        $this->authorizeLab($borrowing->equipment->lab_id);
        $this->authorizeApprovingAdmin($borrowing);
        if ($borrowing->status !== 'approved') {
            return back()->with('error', 'รายการนี้ยังไม่ได้รับการอนุมัติ');
        }
        if (! $borrowing->equipment->canBeRequested()) {
            return back()->with('error', 'เครื่องมือนี้ไม่เปิดให้ยืมในขณะนี้');
        }

        $borrowing->update(['status' => 'borrowed', 'picked_up_at' => now(), 'handed_over_by' => auth()->id()]);
        $borrowing->equipment->refreshLoanStatus();

        return back()->with('success', "บันทึกการรับของ {$borrowing->borrow_no} แล้ว");
    }

    // 4) คืน → 5) ตรวจสภาพ
    public function returnItem(Request $request, Borrowing $borrowing)
    {
        $equipment = $borrowing->equipment;
        $this->authorizeLab($equipment->lab_id);
        $this->authorizeApprovingAdmin($borrowing);
        if ($borrowing->status !== 'borrowed') {
            return back()->with('error', 'รายการนี้ไม่อยู่ในสถานะกำลังยืม');
        }

        $data = $request->validate([
            'return_condition' => 'required|in:normal,damaged',
            'return_note' => 'nullable|string|max:1000',
        ]);

        $borrowing->update($data + [
            'status' => 'returned', 'returned_at' => now(), 'received_back_by' => auth()->id(),
        ]);

        if ($data['return_condition'] === 'damaged') {
            $equipment->repairs()->create([
                'report_date' => today(),
                'issue' => "ชำรุดจากการยืม {$borrowing->borrow_no}: ".($data['return_note'] ?? '-'),
                'status' => 'reported',
                'recorded_by' => auth()->id(),
            ]);
            $equipment->update(['status' => 'repair']);
        } else {
            $equipment->refreshLoanStatus();
        }

        return back()->with('success', "บันทึกการคืน {$borrowing->borrow_no} แล้ว");
    }

    public function mine()
    {
        $borrowings = Borrowing::with('equipment.lab')
            ->where('user_id', auth()->id())->latest()->paginate(20);

        return view('borrowings.mine', compact('borrowings'));
    }

    public function cancel(Borrowing $borrowing)
    {
        abort_unless($borrowing->user->is(auth()->user()), 403);
        if ($borrowing->status !== 'pending') {
            return back()->with('error', 'ยกเลิกได้เฉพาะรายการที่รออนุมัติ');
        }
        $borrowing->update(['status' => 'cancelled']);

        return back()->with('success', 'ยกเลิกคำขอแล้ว');
    }

    public function pdf(Borrowing $borrowing, BorrowingPdfService $pdf)
    {
        $user = auth()->user();
        abort_unless($borrowing->user->is($user) || $user->isAdminOfLab($borrowing->equipment->lab_id), 403);
        abort_unless(in_array($borrowing->status, ['approved', 'borrowed', 'returned']), 404);

        if (! $borrowing->pdf_path || ! Storage::disk('local')->exists($borrowing->pdf_path)) {
            $borrowing->update(['pdf_path' => $pdf->generate($borrowing)]);
        }

        return Storage::disk('local')->response($borrowing->pdf_path);
    }

    // ส่งอีเมลถึงผู้รับผิดชอบเครื่องมือ และ CC ถึง admin คนอื่นของห้อง
    private function notifyAdmins(Borrowing $borrowing): bool
    {
        $borrowing->load('equipment.lab.admins', 'equipment.responsible1', 'equipment.responsible2', 'equipment.responsible3', 'selectedApprover', 'user');
        $equipment = $borrowing->equipment;

        $to = $borrowing->selectedApprover?->email ?? $equipment->responsible1?->email;
        $cc = $equipment->lab->admins->pluck('email')->filter()->reject(fn ($e) => $e === $to)->values();
        if (! $to) {
            $to = $cc->shift();
        }
        if (! $to) {
            return false;
        }

        try {
            Mail::to($to)->cc($cc->all())->send(new BorrowRequestedMail($borrowing));

            return true;
        } catch (\Throwable $e) {
            report($e); // ถ้าส่งอีเมลไม่ได้ คำขอยังถูกบันทึกในระบบ

            return false;
        }
    }

    private function authorizeSelectedApprover(Borrowing $borrowing): void
    {
        if ($borrowing->approver_id !== null) {
            abort_unless((int) $borrowing->approver_id === (int) auth()->id(), 403);
        }
    }

    private function authorizeApprovingAdmin(Borrowing $borrowing): void
    {
        abort_unless(
            $borrowing->approved_by !== null
                && (int) $borrowing->approved_by === (int) auth()->id(),
            403,
            'เฉพาะผู้อนุมัติการยืมเท่านั้น'
        );
    }

    // เพิ่มฟังก์ชันนี้ไว้ล่างสุดของไฟล์
    private function notifyBorrower(Borrowing $borrowing): bool
    {
        $borrowing->load('user', 'equipment.lab', 'equipment.responsible', 'approver');
        if (! $borrowing->user->email) {
            return false;
        }

        try {
            Mail::to($borrowing->user->email)->send(new BorrowResultMail($borrowing));

            return true;
        } catch (\Throwable $e) {
            report($e); // ถ้าส่งอีเมลไม่สำเร็จ การอนุมัติยังถูกบันทึกตามปกติ

            return false;
        }
    }
} // ปิดท้ายคลาส Controller
