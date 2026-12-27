<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Equipment extends Model
{
    protected $table = 'equipment';

    // key => [ป้ายภาษาไทย, สี badge ของ Bootstrap]

    public const STATUSES = [

        'available' => ['ใช้งานได้ปกติและยืมได้', 'success'],

        'available_no_loan' => ['ใช้งานได้ปกติแต่ยืมไม่ได้', 'info'],

        'reserved' => ['ถูกจอง (Reserved)', 'primary'],

        'borrowed' => ['ถูกยืม (Borrowed)', 'warning'],

        'repair' => ['ส่งซ่อม (Repair)', 'danger'],

        'calibrating' => ['ส่งสอบเทียบ (Calibrating)', 'secondary'],

        'lost' => ['สูญหาย (Lost)', 'dark'],

        'retired' => ['รอคืนคลัง (Retired)', 'light'],

        'unrepairable' => ['เสียซ่อมไม่ได้ (Unrepairable)', 'dark'],

    ];

    // สถานะที่เปิดรับคำขอยืมได้ (ระบบจะตรวจช่วงเวลาซ้อนทับให้)

    public const LOANABLE = ['available', 'reserved', 'borrowed'];

    protected $fillable = [

        'asset_code', 'name', 'lab_id', 'responsible_id1', 'responsible_id2', 'responsible_id3', 'brand', 'model', 'serial_no',

        'location', 'hide', 'image', 'image_2', 'image_3', 'image_4', 'status', 'description', 'note', 'acquired_date',

        'needs_calibration', 'calibration_interval_months', 'last_calibration_date',

        'next_calibration_date', 'calibration_remind_days', 'calibration_notified_at',

        'created_by', 'updated_by',

    ];

    protected static function booted(): void
    {
        static::creating(function (Equipment $equipment): void {
            $equipment->created_by ??= auth()->id();
        });

        static::updating(function (Equipment $equipment): void {
            $userId = auth()->id();
            if ($userId !== null && ! $equipment->isDirty('updated_by')) {
                $equipment->updated_by = $userId;
            }
        });
    }

    protected function casts(): array
    {

        return [

            'acquired_date' => 'date',

            'last_calibration_date' => 'date',

            'next_calibration_date' => 'date',

            'calibration_notified_at' => 'date',

            'needs_calibration' => 'boolean',
            'hide' => 'boolean',

            // 'price'                   => 'decimal:2',

        ];

    }

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id1');
    }

    public function responsible1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id1');
    }

    public function responsible2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id2');
    }

    public function responsible3(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id3');
    }

    public function responsibleUsers(): Collection
    {
        return collect([$this->responsible1, $this->responsible2, $this->responsible3])
            ->filter()
            ->unique('id')
            ->values();
    }

    public function responsibleIds(): array
    {
        return $this->responsibleUsers()->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class)->latest('report_date');
    }

    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'secondary';
    }

    public function getImageUrlAttribute(): string
    {

        return $this->image ? asset('storage/'.$this->image) : 'https://placehold.co/140x140?text=No+Image';

    }

    public function getImage2UrlAttribute(): string
    {

        return $this->image_2 ? asset('storage/'.$this->image_2) : 'https://placehold.co/140x140?text=No+Image';

    }

    public function getImage3UrlAttribute(): string
    {

        return $this->image_3 ? asset('storage/'.$this->image_3) : 'https://placehold.co/140x140?text=No+Image';

    }

    public function getImage4UrlAttribute(): string
    {

        return $this->image_4 ? asset('storage/'.$this->image_4) : 'https://placehold.co/140x140?text=No+Image';

    }

    public function getCalibrationDueSoonAttribute(): bool
    {

        return $this->needs_calibration && $this->next_calibration_date

            && today()->gte($this->next_calibration_date->copy()->subDays($this->calibration_remind_days ?? 30));

    }

    public function canBeRequested(): bool
    {

        return in_array($this->status, self::LOANABLE, true);

    }

    public function hasOverlap($start, $end, ?int $ignoreId = null): bool
    {

        return $this->borrowings()

            ->whereIn('status', ['approved', 'borrowed'])

            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))

            ->where('start_at', '<', $end)

            ->where('end_at', '>', $start)

            ->exists();

    }

    // ปรับสถานะอัตโนมัติตามการยืม (เฉพาะเมื่ออยู่ในกลุ่มสถานะยืมได้)

    public function refreshLoanStatus(): void
    {

        if (! in_array($this->status, self::LOANABLE, true)) {
            return;
        }

        $status = match (true) {

            $this->borrowings()->where('status', 'borrowed')->exists() => 'borrowed',

            $this->borrowings()->where('status', 'approved')->exists() => 'reserved',

            default => 'available',

        };

        $this->update(['status' => $status]);

    }
}
