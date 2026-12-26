<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Borrowing extends Model
{
    public const STATUSES = [
        'pending' => ['รออนุมัติ', 'warning'],
        'approved' => ['อนุมัติแล้ว / รอรับของ', 'primary'],
        'rejected' => ['ไม่อนุมัติ', 'danger'],
        'borrowed' => ['กำลังยืม', 'info'],
        'returned' => ['คืนแล้ว', 'success'],
        'cancelled' => ['ยกเลิก', 'secondary'],
    ];

    protected $fillable = [
        'borrow_no', 'equipment_id', 'user_id', 'start_at', 'end_at', 'purpose', 'status',
        'approved_by', 'approved_at', 'approver_id', 'reject_reason', 'handed_over_by', 'picked_up_at',
        'received_back_by', 'returned_at', 'return_condition', 'return_note', 'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime', 'end_at' => 'datetime', 'approved_at' => 'datetime',
            'picked_up_at' => 'datetime', 'returned_at' => 'datetime',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function selectedApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'secondary';
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'borrowed' && $this->end_at->isPast();
    }
}
