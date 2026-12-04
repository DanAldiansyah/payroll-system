<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Payroll;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payroll>
 */
class PayrollFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $month = fake()->numberBetween(1, 12);
        $year = (int) now()->format('Y');
        $daysInMonth = CarbonImmutable::create($year, $month, 1)->daysInMonth;
        $workDays = fake()->numberBetween(20, min(28, $daysInMonth));
        $leaveDays = fake()->numberBetween(0, min(2, $daysInMonth - $workDays));
        $absentDays = max(0, 28 - ($workDays + $leaveDays));
        $overtimeDays = max(0, $workDays - 28);
        $basicSalary = fake()->randomElement([2800000, 3500000, 4200000, 5600000]);
        $fixedAllowance = fake()->randomElement([300000, 500000, 750000]);
        $dailyRate = round($basicSalary / 28, 2);
        $lateDays = fake()->numberBetween(0, min(3, $workDays));
        $overtimePay = round($overtimeDays * ($basicSalary / 28), 2);
        $lateDeduction = round($lateDays * ($basicSalary / 28), 2);
        $absentDeduction = round($absentDays * ($basicSalary / 28), 2);
        $netSalary = round($basicSalary + $fixedAllowance + $overtimePay - $lateDeduction - $absentDeduction, 2);

        return [
            'employee_id' => Employee::factory(),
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
            'status' => fake()->randomElement(['draft', 'locked']),
        ];
    }
}
