<?php

namespace App\Services;

use App\Models\Employee;
use Carbon\CarbonImmutable;

class PayrollCalculatorService
{
    private const int STANDARD_WORK_DAYS = 28;

    private const string LATE_CUTOFF_TIME = '08:15:00';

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
            ->get(['scanned_at', 'status']);

        $workDays = 0;
        $lateDays = 0;
        $leaveDays = 0;
        $absentDays = 0;

        foreach ($logs as $log) {
            if ($log->status === 'cuti') {
                $leaveDays++;

                continue;
            }

            if ($log->status === 'alpa') {
                $absentDays++;

                continue;
            }

            $workDays++;

            if ($log->status === 'late' || $log->scanned_at->format('H:i:s') > self::LATE_CUTOFF_TIME) {
                $lateDays++;
            }
        }

        $overtimeDays = max(0, $workDays - self::STANDARD_WORK_DAYS);
        $basicSalary = round((float) $employee->basic_salary, 2);
        $fixedAllowance = round((float) $employee->fixed_allowance, 2);
        $dailyRate = $employee->daily_rate;

        $overtimePay = round($overtimeDays * $dailyRate, 2);
        $lateDeduction = round($lateDays * $dailyRate, 2);
        $absentDeduction = round($absentDays * $dailyRate, 2);
        $netSalary = round($basicSalary + $fixedAllowance + $overtimePay - $lateDeduction - $absentDeduction, 2);

        return [
            'employee_id' => $employee->id,
            'month' => $month,
            'year' => $year,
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
}
