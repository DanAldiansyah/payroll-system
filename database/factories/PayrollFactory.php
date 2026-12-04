<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Payroll;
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
        $basicSalary = fake()->randomElement([2800000, 3500000, 4200000, 5600000]);
        $fixedAllowance = fake()->randomElement([300000, 500000, 750000]);
        $dailyRate = round($basicSalary / 28, 2);
        $overtimeDays = fake()->numberBetween(0, 4);
        $lateDays = fake()->numberBetween(0, 3);
        $absentDays = fake()->numberBetween(0, 2);
        $overtimePay = round($overtimeDays * $dailyRate, 2);
        $lateDeduction = round($lateDays * 25000, 2);
        $absentDeduction = round($absentDays * $dailyRate, 2);
        $netSalary = round($basicSalary + $fixedAllowance + $overtimePay - $lateDeduction - $absentDeduction, 2);

        return [
            'employee_id' => Employee::factory(),
            'month' => fake()->numberBetween(1, 12),
            'year' => (int) now()->format('Y'),
            'work_days' => fake()->numberBetween(20, 28),
            'late_days' => $lateDays,
            'overtime_days' => $overtimeDays,
            'leave_days' => fake()->numberBetween(0, 2),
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
