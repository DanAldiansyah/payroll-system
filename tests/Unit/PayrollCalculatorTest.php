<?php

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Services\PayrollCalculatorService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('calculates payroll for an employee working 28 days on time', function (): void {
    $employee = Employee::factory()->create([
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
    ]);

    for ($day = 1; $day <= 28; $day++) {
        AttendanceLog::factory()->for($employee)->create([
            'scanned_at' => CarbonImmutable::create(2026, 3, $day, 8, 0, 0),
            'status' => 'on_time',
        ]);
    }

    $result = (new PayrollCalculatorService)->calculateForEmployee($employee, 3, 2026);

    expect($result)->toMatchArray([
        'employee_id' => $employee->id,
        'month' => 3,
        'year' => 2026,
        'work_days' => 28,
        'late_days' => 0,
        'overtime_days' => 0,
        'leave_days' => 0,
        'absent_days' => 0,
        'daily_rate' => 100000.0,
        'basic_salary' => 2800000.0,
        'fixed_allowance' => 500000.0,
        'overtime_pay' => 0.0,
        'late_deduction' => 0.0,
        'absent_deduction' => 0.0,
        'net_salary' => 3300000.0,
    ]);
});

it('calculates overtime and late deduction for 29 work days with 1 late arrival', function (): void {
    $employee = Employee::factory()->create([
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
    ]);

    for ($day = 1; $day <= 28; $day++) {
        AttendanceLog::factory()->for($employee)->create([
            'scanned_at' => CarbonImmutable::create(2026, 3, $day, 8, 15, 0),
            'status' => 'on_time',
        ]);
    }

    AttendanceLog::factory()->for($employee)->create([
        'scanned_at' => CarbonImmutable::create(2026, 3, 29, 8, 16, 0),
        'status' => 'late',
    ]);

    $result = (new PayrollCalculatorService)->calculateForEmployee($employee, 3, 2026);

    expect($result)->toMatchArray([
        'work_days' => 29,
        'late_days' => 1,
        'overtime_days' => 1,
        'leave_days' => 0,
        'absent_days' => 0,
        'daily_rate' => 100000.0,
        'overtime_pay' => 100000.0,
        'late_deduction' => 100000.0,
        'absent_deduction' => 0.0,
        'net_salary' => 3300000.0,
    ]);
});

it('deducts for 2 absent days and does not deduct for 1 official leave day', function (): void {
    $employee = Employee::factory()->create([
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
    ]);

    for ($day = 1; $day <= 25; $day++) {
        AttendanceLog::factory()->for($employee)->create([
            'scanned_at' => CarbonImmutable::create(2026, 3, $day, 8, 0, 0),
            'status' => 'on_time',
        ]);
    }

    AttendanceLog::factory()->for($employee)->create([
        'scanned_at' => CarbonImmutable::create(2026, 3, 26, 8, 0, 0),
        'status' => 'cuti',
    ]);

    foreach ([27, 28] as $day) {
        AttendanceLog::factory()->for($employee)->create([
            'scanned_at' => CarbonImmutable::create(2026, 3, $day, 8, 0, 0),
            'status' => 'alpa',
        ]);
    }

    $result = (new PayrollCalculatorService)->calculateForEmployee($employee, 3, 2026);

    expect($result)->toMatchArray([
        'work_days' => 25,
        'late_days' => 0,
        'overtime_days' => 0,
        'leave_days' => 1,
        'absent_days' => 2,
        'daily_rate' => 100000.0,
        'overtime_pay' => 0.0,
        'late_deduction' => 0.0,
        'absent_deduction' => 200000.0,
        'net_salary' => 3100000.0,
    ]);
});

it('counts 28 absent days and deducts full basic salary when employee has 0 work days and 0 leave days', function (): void {
    $employee = Employee::factory()->create([
        'basic_salary' => 3000000,
        'fixed_allowance' => 500000,
    ]);

    $result = (new PayrollCalculatorService)->calculateForEmployee($employee, 3, 2026);

    expect($result)->toMatchArray([
        'work_days' => 0,
        'late_days' => 0,
        'overtime_days' => 0,
        'leave_days' => 0,
        'absent_days' => 28,
        'basic_salary' => 3000000.0,
        'fixed_allowance' => 500000.0,
        'overtime_pay' => 0.0,
        'late_deduction' => 0.0,
        'absent_deduction' => 3000000.0,
        'net_salary' => 500000.0,
    ]);
});

it('treats missing check-out and check-out before 16:30 WIB as absent days', function (): void {
    $employee = Employee::factory()->create([
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
    ]);

    AttendanceLog::factory()->for($employee)->create([
        'scanned_at' => CarbonImmutable::create(2026, 3, 1, 8, 0, 0),
        'check_out_at' => null,
        'status' => 'on_time',
    ]);

    AttendanceLog::factory()->for($employee)->create([
        'scanned_at' => CarbonImmutable::create(2026, 3, 2, 8, 0, 0),
        'check_out_at' => CarbonImmutable::create(2026, 3, 2, 14, 0, 0),
        'status' => 'on_time',
    ]);

    AttendanceLog::factory()->for($employee)->create([
        'scanned_at' => CarbonImmutable::create(2026, 3, 3, 8, 0, 0),
        'check_out_at' => CarbonImmutable::create(2026, 3, 3, 16, 30, 0),
        'status' => 'on_time',
    ]);

    $result = (new PayrollCalculatorService)->calculateForEmployee($employee, 3, 2026);

    expect($result)->toMatchArray([
        'work_days' => 1,
        'absent_days' => 27,
        'absent_deduction' => 2700000.0,
        'net_salary' => 600000.0,
    ]);
});
