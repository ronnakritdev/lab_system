<?php
namespace App\Exports\Sheets;

use App\Models\Repair;

class RepairsSheet extends BaseSheet
{
    public function __construct(private ?int $labId, private string $from, private string $to) {}

    public function title(): string { return 'ประวัติการซ่อม'; }

    public function headings(): array
    {
        return ['วันที่แจ้ง', 'รหัสครุภัณฑ์', 'ชื่อเครื่องมือ', 'ห้องแล็บ', 'ปัญหา', 'การแก้ไข',
                'ผู้ซ่อม / บริษัท', 'ค่าใช้จ่าย (บาท)', 'วันที่ซ่อมเสร็จ', 'สถานะ', 'ผู้บันทึก'];
    }

    public function collection()
    {
        return Repair::with('equipment.lab', 'recorder')
            ->when($this->labId, fn ($q) => $q->whereHas('equipment', fn ($e) => $e->where('lab_id', $this->labId)))
            ->whereBetween('report_date', [$this->from, $this->to])
            ->orderBy('report_date')->get()
            ->map(fn ($r) => [
                self::d($r->report_date, 'd/m/Y'), $r->equipment->asset_code, $r->equipment->name,
                $r->equipment->lab->code, $r->issue, $r->action_taken, $r->vendor,
                $r->cost !== null ? (float) $r->cost : null,
                self::d($r->fixed_date, 'd/m/Y'), Repair::STATUSES[$r->status] ?? $r->status, $r->recorder?->name,
            ]);
    }
}