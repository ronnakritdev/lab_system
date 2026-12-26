<?php

namespace App\Console\Commands;

use App\Mail\CalibrationReminderMail;
use App\Models\Equipment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendCalibrationReminders extends Command
{
    protected $signature = 'lab:calibration-remind';

    protected $description = 'ส่งอีเมลแจ้งเตือนครุภัณฑ์ที่ใกล้ครบรอบสอบเทียบ';

    public function handle(): int
    {
        $items = Equipment::with('responsible', 'lab.admins')
            ->where('needs_calibration', true)
            ->whereNotNull('next_calibration_date')
            ->whereNotIn('status', ['lost', 'retired', 'unrepairable'])
            ->where(fn ($q) => $q->whereNull('calibration_notified_at')
                ->orWhere('calibration_notified_at', '<=', today()->subDays(7))) // เตือนซ้ำทุก 7 วัน
            ->get()
            ->filter(fn ($e) => $e->calibration_due_soon);

        foreach ($items as $equipment) {
            $to = $equipment->responsibleUsers()->pluck('email')->filter()->first()
                ?? $equipment->lab->admins->pluck('email')->filter()->first();
            if (! $to) {
                continue;
            }

            try {
                Mail::to($to)->send(new CalibrationReminderMail($equipment));
                $equipment->update(['calibration_notified_at' => today()]);
                $this->info("แจ้งเตือนแล้ว: {$equipment->asset_code}");
            } catch (\Throwable $exception) {
                report($exception);
                $this->error("ส่งแจ้งเตือน {$equipment->asset_code} ไม่สำเร็จ");
            }
        }

        $this->info("รวม {$items->count()} รายการ");

        return self::SUCCESS;
    }
}
