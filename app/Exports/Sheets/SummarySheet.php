<?php
namespace App\Exports\Sheets;

use App\Models\{Equipment, Lab};

class SummarySheet extends BaseSheet
{
    public function __construct(private ?int $labId) {}

    public function title(): string { return 'สรุปตามห้อง'; }

    public function headings(): array
    {
        return array_merge(['ห้องแล็บ'], array_column(Equipment::STATUSES, 0), ['รวม']);
    }

    public function collection()
    {
        $counts = Equipment::selectRaw('lab_id, status, COUNT(*) AS total')
            ->groupBy('lab_id', 'status')->get()->groupBy('lab_id');

        return Lab::when($this->labId, fn ($q) => $q->where('id', $this->labId))
            ->orderBy('id')->get()
            ->map(function ($lab) use ($counts) {
                $row   = ($counts[$lab->id] ?? collect())->pluck('total', 'status');
                $cells = array_map(fn ($s) => (int) ($row[$s] ?? 0), array_keys(Equipment::STATUSES));
                return array_merge([$lab->name], $cells, [array_sum($cells)]);
            });
    }
}