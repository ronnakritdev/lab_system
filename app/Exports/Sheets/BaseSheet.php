<?php
namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\{FromCollection, ShouldAutoSize, WithHeadings,
    WithStrictNullComparison, WithStyles, WithTitle};
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

abstract class BaseSheet implements FromCollection, WithHeadings, WithTitle,
    ShouldAutoSize, WithStyles, WithStrictNullComparison   // ให้ค่า 0 แสดงเป็น 0 ไม่ใช่ช่องว่าง
{
    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');
        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());
        return [1 => [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '0D6EFD']],
        ]];
    }

    protected static function d($date, string $format = 'd/m/Y H:i'): string
    {
        return $date ? $date->format($format) : '';
    }
}