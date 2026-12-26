<?php

namespace App\Exports\Sheets;

use App\Models\Equipment;

class EquipmentSheet extends BaseSheet
{
    public function __construct(private ?int $labId) {}

    public function title(): string
    {
        return 'รายการครุภัณฑ์';
    }

    public function headings(): array
    {
        return ['รหัสครุภัณฑ์', 'ชื่อเครื่องมือ', 'ห้องแล็บ', 'ยี่ห้อ', 'รุ่น', 'Serial No.', 'Location',
            'ผู้รับผิดชอบ', 'สถานะ', 'ราคา (บาท)', 'วันที่จัดซื้อ', 'ต้องสอบเทียบ', 'รอบสอบเทียบ (เดือน)',
            'สอบเทียบล่าสุด', 'ครบกำหนดสอบเทียบ', 'จำนวนครั้งที่ถูกยืม', 'หมายเหตุ'];
    }

    public function collection()
    {
        return Equipment::with('lab', 'responsible1', 'responsible2', 'responsible3')
            ->withCount(['borrowings' => fn ($q) => $q->whereIn('status', ['approved', 'borrowed', 'returned'])])
            ->when($this->labId, fn ($q) => $q->where('lab_id', $this->labId))
            ->orderBy('lab_id')->orderBy('asset_code')->get()
            ->map(fn ($e) => [
                $e->asset_code, $e->name, $e->lab->code, $e->brand, $e->model, $e->serial_no, $e->location,
                $e->responsibleUsers()->map(fn ($responsible) => $responsible->name)->implode(', ') ?: null, $e->status_label,
                $e->price !== null ? (float) $e->price : null,
                self::d($e->purchase_date, 'd/m/Y'),
                $e->needs_calibration ? 'ใช่' : 'ไม่',
                $e->calibration_interval_months,
                self::d($e->last_calibration_date, 'd/m/Y'),
                self::d($e->next_calibration_date, 'd/m/Y'),
                $e->borrowings_count,
                $e->note,
            ]);
    }
}
