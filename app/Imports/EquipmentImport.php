<?php

namespace App\Imports;

use App\Models\Equipment;
use App\Models\Lab;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class EquipmentImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;

    public array $errors = [];

    public function __construct(
        private readonly ?int $userId = null,
        private readonly ?int $labId = null,
    ) {}

    public function collection(Collection $rows): void
    {
        $labsByCode = Lab::pluck('id', 'code')
            ->mapWithKeys(fn ($id, $code) => [mb_strtolower(trim((string) $code)) => $id])
            ->all();
        $labsByName = Lab::pluck('id', 'name')
            ->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim((string) $name)) => $id])
            ->all();
        $userId = $this->userId ?? auth()->id();

        foreach ($rows as $i => $row) {
            $line = $i + 2; // เลขแถวใน Excel (แถว 1 = หัวตาราง)

            $assetCode = $this->rowValue($row, ['asset_code', 'รหัสครุภัณฑ์', 'รหัสเครื่องมือ']);
            $name = $this->rowValue($row, ['name', 'ชื่อเครื่องมือ']);

            if (blank($assetCode) || blank($name)) {
                $this->errors[] = "แถว {$line}: ไม่มีรหัสครุภัณฑ์หรือชื่อเครื่องมือ";

                continue;
            }

            $labValue = $this->rowValue($row, ['lab_code', 'lab_id', 'ห้องแล็บ', 'รหัสห้องแล็บ']);
            $labId = $this->labId;

            if (! blank($labValue)) {
                $normalizedLabValue = mb_strtolower(trim((string) $labValue));
                $labId = is_numeric($labValue)
                    ? (int) $labValue
                    : ($labsByCode[$normalizedLabValue] ?? $labsByName[$normalizedLabValue] ?? null);
            }

            if (! $labId || ! Lab::whereKey($labId)->exists()) {
                $this->errors[] = "แถว {$line}: ไม่พบรหัสห้องแล็บ '{$labValue}'";

                continue;
            }

            $responsibleId1 = $this->foreignKeyValue($row, 'responsible_id1', User::class)
                ?? $this->foreignKeyValue($row, 'responsible_id', User::class);
            $responsibleId2 = $this->foreignKeyValue($row, 'responsible_id2', User::class);
            $responsibleId3 = $this->foreignKeyValue($row, 'responsible_id3', User::class);
            $createdBy = $this->foreignKeyValue($row, 'created_by', User::class) ?? $userId;
            $updatedBy = $this->foreignKeyValue($row, 'updated_by', User::class);

            $equipment = Equipment::firstOrNew(['asset_code' => trim((string) $assetCode)]);
            $hideValue = $this->hideValue($row);

            $equipment->fill([
                'name' => trim((string) $name),
                'lab_id' => $labId,
                'responsible_id1' => $responsibleId1,
                'responsible_id2' => $responsibleId2,
                'responsible_id3' => $responsibleId3,
                'brand' => $this->rowValue($row, ['brand', 'ยี่ห้อ']),
                'model' => $this->rowValue($row, ['model', 'รุ่น']),
                'serial_no' => $this->rowValue($row, ['serial_no', 'serial no.', 'Serial No.', 'Serial No']),
                'location' => $this->rowValue($row, ['location', 'Location']),
                'image' => $this->rowValue($row, ['image']),
                'image_2' => $this->rowValue($row, ['image_2']),
                'image_3' => $this->rowValue($row, ['image_3']),
                'image_4' => $this->rowValue($row, ['image_4']),
                'status' => $this->statusValue($row),
                'description' => $this->rowValue($row, ['description', 'รายละเอียด']),
                'note' => $this->rowValue($row, ['note', 'หมายเหตุ']),
                'acquired_date' => $this->toDate($this->rowValue($row, [
                    'acquired_date', 'purchase_date', 'วันที่จัดซื้อ',
                ])),
                'needs_calibration' => $this->needsCalibrationValue($row),
                'calibration_interval_months' => $this->integerValue($row, 'calibration_interval_months'),
                'last_calibration_date' => $this->toDate($this->rowValue($row, ['last_calibration_date'])),
                'next_calibration_date' => $this->toDate($this->rowValue($row, ['next_calibration_date'])),
                'calibration_notified_at' => $this->toDate($this->rowValue($row, ['calibration_notified_at'])),
            ]);

            if (! $equipment->exists || $hideValue !== null) {
                $equipment->hide = $hideValue ?? false;
            }

            if ($equipment->exists) {
                $equipment->updated_by = $updatedBy ?? $userId;
            } else {
                $equipment->created_by = $createdBy;
                $equipment->updated_by = $updatedBy;
            }

            $createdAt = $this->toDateTime($this->rowValue($row, ['created_at']));
            $updatedAt = $this->toDateTime($this->rowValue($row, ['updated_at']));

            if ($createdAt !== null) {
                $equipment->created_at = $createdAt;
            }

            if ($updatedAt !== null) {
                $equipment->updated_at = $updatedAt;
            }

            $equipment->save();
            $this->imported++;
        }
    }

    private function rowValue(Collection $row, array $keys): mixed
    {
        foreach ($keys as $key) {
            if ($row->has($key)) {
                return $row->get($key);
            }
        }

        $normalizedKeys = array_map(
            fn (string $key): string => $this->normalizeHeading($key),
            $keys,
        );

        foreach ($row as $key => $value) {
            if (in_array($this->normalizeHeading((string) $key), $normalizedKeys, true)) {
                return $value;
            }
        }

        return null;
    }

    private function normalizeHeading(string $heading): string
    {
        $heading = trim(mb_strtolower($heading));

        if (preg_match('/[^\x00-\x7F]/', $heading)) {
            return $heading;
        }

        return Str::slug($heading, '_');
    }

    private function statusValue(Collection $row): string
    {
        $status = $this->rowValue($row, ['status', 'สถานะ']);
        $statusKey = is_string($status) ? mb_strtolower(trim($status)) : null;

        if ($statusKey !== null) {
            foreach (Equipment::STATUSES as $key => $labels) {
                if ($statusKey === $key || $statusKey === mb_strtolower(trim((string) $labels[0]))) {
                    return $key;
                }
            }
        }

        return is_string($status) && array_key_exists($status, Equipment::STATUSES)
            ? $status
            : array_key_first(Equipment::STATUSES);
    }

    private function needsCalibrationValue(Collection $row): bool
    {
        $value = $this->rowValue($row, ['needs_calibration', 'ต้องสอบเทียบ']);
        $normalized = mb_strtolower(trim((string) $value));

        return in_array($normalized, ['1', 'true', 'yes', 'y', 'ใช่'], true);
    }

    private function hideValue(Collection $row): ?bool
    {
        $value = $this->rowValue($row, ['hide', 'ซ่อน']);

        if (blank($value)) {
            return null;
        }

        $normalized = mb_strtolower(trim((string) $value));

        if (in_array($normalized, ['1', 'true', 'yes', 'y', 'ซ่อน', 'hide'], true)) {
            return true;
        }

        if (in_array($normalized, ['0', 'false', 'no', 'n', 'ไม่ซ่อน', 'unhide'], true)) {
            return false;
        }

        return null;
    }

    private function integerValue(Collection $row, string $key): ?int
    {
        $value = $this->rowValue($row, [$key]);

        return is_numeric($value) ? (int) $value : null;
    }

    private function foreignKeyValue(Collection $row, string $key, string $model): ?int
    {
        $value = $this->rowValue($row, [$key]);

        if (! is_numeric($value)) {
            return null;
        }

        $id = (int) $value;

        return $model::whereKey($id)->exists() ? $id : null;
    }

    // Excel อาจส่งวันที่มาเป็นตัวเลข (เช่น 45061) หรือเป็นข้อความ จึงต้องแปลงทั้งสองแบบ
    private function toDate($value): ?string
    {
        if (blank($value)) {
            return null;
        }
        try {
            return is_numeric($value)
                ? Date::excelToDateTimeObject($value)->format('Y-m-d')
                : Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function toDateTime($value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            return is_numeric($value)
                ? Date::excelToDateTimeObject($value)->format('Y-m-d H:i:s')
                : Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
