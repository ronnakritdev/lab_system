<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Repair extends Model
{
    public const STATUSES = [
        'reported' => 'แจ้งซ่อม',
        'in_progress' => 'กำลังซ่อม',
        'fixed' => 'ซ่อมเสร็จ',
        'unrepairable' => 'ซ่อมไม่ได้',
    ];

    protected $fillable = [
        'equipment_id', 'report_date', 'issue', 'start_fix_date', 'action_taken',
        'vendor', 'cost', 'warranty_data', 'fixed_date', 'status', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'start_fix_date' => 'date:Y-m-d',
            'fixed_date' => 'date',
            'cost' => 'decimal:2',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
