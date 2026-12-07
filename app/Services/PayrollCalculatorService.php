<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\Payroll;
use Carbon\CarbonImmutable;

class PayrollCalculatorService
{
    private const int STANDARD_WORK_DAYS = 28;

    private const string CHECK_OUT_EARLIEST_TIME = '16:30:00';

    /**
     * Calculate monthly payroll breakdown for an employee.
     *
     * @return array{
     *     employee_id: int,
     *     month: int,
     *     year: int,
     *     work_days: int,
     *     late_days: int,
     *     overtime_days: int,
     *     leave_days: int,
     *     absent_days: int,
     *     daily_rate: float,
     *     basic_salary: float,
     *     fixed_allowance: float,
     *     overtime_pay: float,
     *     late_deduction: float,
     *     absent_deduction: float,
     *     net_salary: float,
     * }
     */
    public function calculateForEmployee(Employee $employee, int $month, int $year): array
    {
        $periodStart = CarbonImmutable::create($year, $month, 1)->startOfMonth();
        $periodEnd = $periodStart->endOfMonth();

        $logs = $employee->attendanceLogs()
            ->whereBetween('scanned_at', [$periodStart, $periodEnd])
            ->orderBy('scanned_at')
            ->get(['scanned_at', 'check_out_at', 'scanned_date', 'status'])
            ->unique(fn ($log): string => $log->scanned_date ?? $log->scanned_at->toDateString());

        $workDays = 0;
        $lateDays = 0;
        $leaveDays = 0;

        foreach ($logs as $log) {
            if ($log->status === 'cuti') {
                $leaveDays++;

                continue;
            }

            if ($log->status === 'alpa') {
                continue;
            }

            if ($log->check_out_at === null || $log->check_out_at->format('H:i:s') < self::CHECK_OUT_EARLIEST_TIME) {
                continue;
            }

            $workDays++;

            if ($log->status === 'late') {
                $lateDays++;
            }
        }

        $workDays = min($workDays, $periodStart->daysInMonth);
        $lateDays = min($lateDays, $workDays);
        $leaveDays = min($leaveDays, max(0, $periodStart->daysInMonth - $workDays));

        return [
            'employee_id' => $employee->id,
            'month' => $month,
            'year' => $year,
            ...$this->calculateBreakdown(
                basicSalary: (float) $employee->basic_salary,
                fixedAllowance: (float) $employee->fixed_allowance,
                workDays: $workDays,
                lateDays: $lateDays,
                leaveDays: $leaveDays,
            ),
        ];
    }

    /**
     * Calculate payroll monetary breakdown from salary and attendance totals.
     *
     * @return array{
     *     work_days: int,
     *     late_days: int,
     *     overtime_days: int,
     *     leave_days: int,
     *     absent_days: int,
     *     daily_rate: float,
     *     basic_salary: float,
     *     fixed_allowance: float,
     *     overtime_pay: float,
     *     late_deduction: float,
     *     absent_deduction: float,
     *     net_salary: float,
     * }
     */
    public function calculateBreakdown(
        float $basicSalary,
        float $fixedAllowance,
        int $workDays,
        int $lateDays,
        int $leaveDays,
    ): array {
        $workDays = max(0, $workDays);
        $lateDays = max(0, $lateDays);
        $leaveDays = max(0, $leaveDays);
        $basicSalary = round(max(0.0, $basicSalary), 2);
        $fixedAllowance = round(max(0.0, $fixedAllowance), 2);

        $absentDays = max(0, self::STANDARD_WORK_DAYS - ($workDays + $leaveDays));
        $overtimeDays = max(0, $workDays - self::STANDARD_WORK_DAYS);
        $rawDailyRate = $basicSalary / self::STANDARD_WORK_DAYS;
        $dailyRate = round($rawDailyRate, 2);

        $overtimePay = round($overtimeDays * $rawDailyRate, 2);
        $lateDeduction = round($lateDays * $rawDailyRate, 2);
        $absentDeduction = $absentDays > 0 ? round($absentDays * $rawDailyRate, 2) : 0.0;
        $netSalary = round($basicSalary + $fixedAllowance + $overtimePay - $lateDeduction - $absentDeduction, 2);

        return [
            'work_days' => $workDays,
            'late_days' => $lateDays,
            'overtime_days' => $overtimeDays,
            'leave_days' => $leaveDays,
            'absent_days' => $absentDays,
            'daily_rate' => $dailyRate,
            'basic_salary' => $basicSalary,
            'fixed_allowance' => $fixedAllowance,
            'overtime_pay' => $overtimePay,
            'late_deduction' => $lateDeduction,
            'absent_deduction' => $absentDeduction,
            'net_salary' => $netSalary,
        ];
    }

    /**
     * Recalculate an existing draft payroll for the given employee and period.
     */
    public function syncDraftForEmployee(int $employeeId, int $month, int $year): void
    {
        $payroll = Payroll::query()
            ->with('employee')
            ->where('employee_id', $employeeId)
            ->where('month', $month)
            ->where('year', $year)
            ->where('status', 'draft')
            ->first();

        if (! $payroll || ! $payroll->employee) {
            return;
        }

        $payroll->update($this->calculateForEmployee($payroll->employee, $month, $year));
    }

    /**
     * Recalculate all draft payrolls for an employee after salary or allowance changes.
     */
    public function syncDraftsForSalaryChange(Employee $employee): void
    {
        $draftPayrolls = $employee->payrolls()
            ->where('status', 'draft')
            ->get();

        foreach ($draftPayrolls as $payroll) {
            $payroll->update($this->calculateBreakdown(
                basicSalary: (float) $employee->basic_salary,
                fixedAllowance: (float) $employee->fixed_allowance,
                workDays: (int) $payroll->work_days,
                lateDays: (int) $payroll->late_days,
                leaveDays: (int) $payroll->leave_days,
            ));
        }
    }

    /**
     * Mark early check-outs (< 16:30 WIB), missed check-outs, and optionally no-tap employees as alpa.
     */
    public function markIncompleteLogsAsAbsent(CarbonImmutable $upToDate, bool $createMissingForDate = false): int
    {
        $cutoffDate = $upToDate->toDateString();
        $affected = 0;

        $incompleteLogs = AttendanceLog::query()
            ->whereIn('status', ['on_time', 'late'])
            ->where(function ($query) use ($cutoffDate): void {
                $query->whereNotNull('check_out_at')
                    ->orWhere('scanned_date', '<=', $cutoffDate);
            })
            ->get();

        foreach ($incompleteLogs as $log) {
            if ($log->check_out_at !== null && $log->check_out_at->format('H:i:s') < self::CHECK_OUT_EARLIEST_TIME) {
                $log->update([
                    'status' => 'alpa',
                    'remarks' => $log->remarks ?: 'Pulang sebelum jam pulang (< 16:30 WIB)',
                ]);
                $affected++;

                continue;
            }

            if ($log->check_out_at === null && $log->scanned_date <= $cutoffDate) {
                $log->update([
                    'status' => 'alpa',
                    'remarks' => $log->remarks ?: 'Tidak absen pulang',
                ]);
                $affected++;
            }
        }

        if ($createMissingForDate) {
            $presentEmployeeIds = AttendanceLog::query()
                ->where('scanned_date', $cutoffDate)
                ->pluck('employee_id')
                ->all();

            $absentEmployees = Employee::query()
                ->when($presentEmployeeIds !== [], fn ($query) => $query->whereNotIn('id', $presentEmployeeIds))
                ->get(['id']);

            foreach ($absentEmployees as $employee) {
                AttendanceLog::create([
                    'employee_id' => $employee->id,
                    'scanned_at' => $upToDate->setTime(23, 59, 0),
                    'check_out_at' => null,
                    'status' => 'alpa',
                    'remarks' => 'Tidak absen di hari ini',
                ]);
                $affected++;
            }
        }

        return $affected;
    }
}
