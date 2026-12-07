<?php

namespace App\Models;

use App\Services\PayrollCalculatorService;
use Carbon\CarbonImmutable;
use Database\Factories\AttendanceLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id',
    'scanned_at',
    'check_out_at',
    'status',
    'remarks',
])]
class AttendanceLog extends Model
{
    /** @use HasFactory<AttendanceLogFactory> */
    use HasFactory;

    public const string CHECK_OUT_EARLIEST_TIME = '16:30:00';

    protected static function booted(): void
    {
        static::saving(function (self $log): void {
            if ($log->scanned_at !== null) {
                $log->scanned_date = $log->scanned_at->toDateString();
            }

            if (
                $log->check_out_at !== null
                && in_array($log->status, ['on_time', 'late'], true)
                && $log->check_out_at->format('H:i:s') < self::CHECK_OUT_EARLIEST_TIME
            ) {
                $log->status = 'alpa';
                $log->remarks = $log->remarks ?: 'Pulang sebelum jam pulang (< 16:30 WIB)';
            }
        });

        static::saved(function (self $log): void {
            $targets = [];

            if ($log->scanned_at !== null) {
                $targets["{$log->employee_id}-{$log->scanned_at->year}-{$log->scanned_at->month}"] = [
                    $log->employee_id,
                    $log->scanned_at->month,
                    $log->scanned_at->year,
                ];
            }

            $originalEmployeeId = $log->getRawOriginal('employee_id');
            $originalScannedAt = $log->getRawOriginal('scanned_at');

            if ($originalEmployeeId !== null && $originalScannedAt !== null) {
                $originalDate = CarbonImmutable::parse($originalScannedAt);
                $targets["{$originalEmployeeId}-{$originalDate->year}-{$originalDate->month}"] = [
                    (int) $originalEmployeeId,
                    $originalDate->month,
                    $originalDate->year,
                ];
            }

            $calculator = app(PayrollCalculatorService::class);

            foreach ($targets as [$employeeId, $month, $year]) {
                $calculator->syncDraftForEmployee($employeeId, $month, $year);
            }
        });

        static::deleted(function (self $log): void {
            if ($log->scanned_at === null) {
                return;
            }

            app(PayrollCalculatorService::class)->syncDraftForEmployee(
                $log->employee_id,
                $log->scanned_at->month,
                $log->scanned_at->year,
            );
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
            'check_out_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
