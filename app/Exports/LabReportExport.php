<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class LabReportExport implements WithMultipleSheets
{
    public function __construct(private ?int $labId, private string $from, private string $to) {}

    public function sheets(): array
    {
        return [
            new Sheets\SummarySheet($this->labId),
            new Sheets\EquipmentSheet($this->labId),
            new Sheets\BorrowingsSheet($this->labId, $this->from, $this->to),
            new Sheets\RepairsSheet($this->labId, $this->from, $this->to),
        ];
    }
}