<?php

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\Payroll;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('calculates employee daily rate from basic salary divided by 28', function (): void {
    $exactEmployee = Employee::factory()->create(['basic_salary' => 4200000]);
    $roundedEmployee = Employee::factory()->create(['basic_salary' => 3000000]);

    expect($exactEmployee->daily_rate)->toBe(150000.0)
        ->and($roundedEmployee->daily_rate)->toBe(107142.86);
});

it('links employee with attendance logs and payrolls', function (): void {
    $employee = Employee::factory()->create();
    $log = AttendanceLog::factory()->for($employee)->create();
    $payroll = Payroll::factory()->for($employee)->create();

    expect($employee->attendanceLogs)->toHaveCount(1)
        ->and($employee->payrolls)->toHaveCount(1)
        ->and($log->employee->is($employee))->toBeTrue()
        ->and($payroll->employee->is($employee))->toBeTrue();
});

it('seeds five dummy employees with fingerprint ids FP001 through FP005', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(Employee::count())->toBe(5)
        ->and(Employee::orderBy('fingerprint_id')->pluck('fingerprint_id')->all())
        ->toBe(['FP001', 'FP002', 'FP003', 'FP004', 'FP005']);
});
