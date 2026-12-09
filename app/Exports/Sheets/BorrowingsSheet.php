<?php
namespace App\Exports\Sheets;

use App\Models\Borrowing;
use Illuminate\Support\Carbon;

class BorrowingsSheet extends BaseSheet
{
    public function __construct(private ?int $labId, private string $from, private string $to) {}

    public function title(): string { return 'ประวัติการยืม'; }

    public function headings(): array
    {
        return ['เลขที่', 'รหัสครุภัณฑ์', 'ชื่อเครื่องมือ', 'ห้องแล็บ', 'ผู้ยืม', 'เลขประจำตัวพนักงาน',
                'เบอร์ภายใน', 'เบอร์มือถือ', 'อีเมล', 'เริ่มยืม', 'กำหนดคืน', 'วันที่รับของ', 'วันที่คืนจริง',
                'สถานะ', 'สภาพเมื่อคืน', 'คืนเกินกำหนด', 'ผู้อนุมัติ', 'วัตถุประสงค์'];
    }

    public function collection()
    {
        $conditions = ['normal' => 'ปกติ', 'damaged' => 'ชำรุด'];

        return Borrowing::with('equipment.lab', 'user', 'approver')
            ->when($this->labId, fn ($q) => $q->whereHas('equipment', fn ($e) => $e->where('lab_id', $this->labId)))
            ->whereBetween('start_at', [Carbon::parse($this->from)->startOfDay(), Carbon::parse($this->to)->endOfDay()])
            ->orderBy('start_at')->get()
            ->map(function ($b) use ($conditions) {
                $late = ($b->returned_at && $b->returned_at->gt($b->end_at)) || $b->is_overdue;
                return [
                    $b->borrow_no, $b->equipment->asset_code, $b->equipment->name, $b->equipment->lab->code,
                    $b->user->name, $b->user->employee_id, $b->user->phone_internal, $b->user->phone_mobile, $b->user->email,
                    self::d($b->start_at), self::d($b->end_at), self::d($b->picked_up_at), self::d($b->returned_at),
                    $b->status_label, $conditions[$b->return_condition] ?? '', $late ? 'ใช่' : '',
                    $b->approver?->name, $b->purpose,
                ];
            });
    }
}