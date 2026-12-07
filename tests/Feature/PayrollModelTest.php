<?php

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\Payroll;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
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

it('enforces database check constraints on payroll attendance bounds', function (): void {
    $employee = Employee::factory()->create();

    expect(fn () => Payroll::factory()->for($employee)->create([
        'month' => 2,
        'year' => 2026,
        'work_days' => 26,
        'late_days' => 0,
        'leave_days' => 3,
    ]))->toThrow(QueryException::class);

    expect(fn () => Payroll::factory()->for($employee)->create([
        'month' => 2,
        'year' => 2026,
        'work_days' => 10,
        'late_days' => 11,
        'leave_days' => 0,
    ]))->toThrow(QueryException::class);

    $leapPayroll = Payroll::factory()->for($employee)->create([
        'month' => 2,
        'year' => 2024,
        'work_days' => 29,
        'late_days' => 1,
        'leave_days' => 0,
    ]);

    expect($leapPayroll->exists)->toBeTrue();
});

it('syncs draft payroll when attendance logs are created, updated, moved across months, or deleted', function (): void {
    $employee = Employee::factory()->create([
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
    ]);

    $marchPayroll = Payroll::factory()->for($employee)->create([
        'month' => 3,
        'year' => 2026,
        'work_days' => 0,
        'late_days' => 0,
        'leave_days' => 0,
        'absent_days' => 28,
        'net_salary' => 500000,
        'status' => 'draft',
    ]);

    $aprilPayroll = Payroll::factory()->for($employee)->create([
        'month' => 4,
        'year' => 2026,
        'work_days' => 0,
        'late_days' => 0,
        'leave_days' => 0,
        'absent_days' => 28,
        'net_salary' => 500000,
        'status' => 'draft',
    ]);

    $log = AttendanceLog::factory()->for($employee)->create([
        'scanned_at' => '2026-03-10 08:30:00',
        'status' => 'late',
    ]);

    $marchPayroll->refresh();
    expect($marchPayroll->work_days)->toBe(1)
        ->and($marchPayroll->late_days)->toBe(1)
        ->and($marchPayroll->absent_days)->toBe(27)
        ->and((float) $marchPayroll->net_salary)->toBe(500000.0);

    $log->update([
        'scanned_at' => '2026-03-10 08:00:00',
        'status' => 'on_time',
    ]);

    $marchPayroll->refresh();
    expect($marchPayroll->work_days)->toBe(1)
        ->and($marchPayroll->late_days)->toBe(0)
        ->and($marchPayroll->absent_days)->toBe(27)
        ->and((float) $marchPayroll->net_salary)->toBe(600000.0);

    $log->update([
        'scanned_at' => '2026-04-10 08:00:00',
        'check_out_at' => '2026-04-10 17:00:00',
    ]);

    $marchPayroll->refresh();
    $aprilPayroll->refresh();
    expect($marchPayroll->work_days)->toBe(0)
        ->and($marchPayroll->absent_days)->toBe(28)
        ->and((float) $marchPayroll->net_salary)->toBe(500000.0)
        ->and($aprilPayroll->work_days)->toBe(1)
        ->and($aprilPayroll->absent_days)->toBe(27)
        ->and((float) $aprilPayroll->net_salary)->toBe(600000.0);

    $log->delete();

    $aprilPayroll->refresh();
    expect($aprilPayroll->work_days)->toBe(0)
        ->and($aprilPayroll->absent_days)->toBe(28)
        ->and((float) $aprilPayroll->net_salary)->toBe(500000.0);
});

it('does not modify locked payroll when attendance logs change', function (): void {
    $employee = Employee::factory()->create([
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
    ]);

    $lockedPayroll = Payroll::factory()->for($employee)->create([
        'month' => 3,
        'year' => 2026,
        'work_days' => 28,
        'late_days' => 0,
        'leave_days' => 0,
        'absent_days' => 0,
        'net_salary' => 3300000,
        'status' => 'locked',
    ]);

    AttendanceLog::factory()->for($employee)->create([
        'scanned_at' => '2026-03-10 08:30:00',
        'status' => 'late',
    ]);

    $lockedPayroll->refresh();
    expect($lockedPayroll->work_days)->toBe(28)
        ->and((float) $lockedPayroll->net_salary)->toBe(3300000.0);

    expect($lockedPayroll->update(['work_days' => 10]))->toBeFalse()
        ->and($lockedPayroll->delete())->toBeFalse()
        ->and($lockedPayroll->fresh()->work_days)->toBe(28);
});

it('enforces unique attendance per employee per date and honors manual on_time override', function (): void {
    $employee = Employee::factory()->create([
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
    ]);

    $payroll = Payroll::factory()->for($employee)->create([
        'month' => 3,
        'year' => 2026,
        'work_days' => 0,
        'late_days' => 0,
        'leave_days' => 0,
        'absent_days' => 28,
        'net_salary' => 500000,
        'status' => 'draft',
    ]);

    $log = AttendanceLog::factory()->for($employee)->create([
        'scanned_at' => '2026-03-10 08:30:00',
        'status' => 'late',
    ]);

    expect(fn () => AttendanceLog::factory()->for($employee)->create([
        'scanned_at' => '2026-03-10 17:00:00',
        'status' => 'late',
    ]))->toThrow(QueryException::class);

    $log->update(['status' => 'on_time']);

    $payroll->refresh();
    expect($payroll->work_days)->toBe(1)
        ->and($payroll->late_days)->toBe(0)
        ->and((float) $payroll->late_deduction)->toBe(0.0)
        ->and((float) $payroll->net_salary)->toBe(600000.0);
});

it('marks missed check-out, early check-out, and no-tap employees as alpa via artisan command', function (): void {
    $completeEmployee = Employee::factory()->create();
    $missedOutEmployee = Employee::factory()->create();
    $earlyOutEmployee = Employee::factory()->create();
    $noTapEmployee = Employee::factory()->create();

    $completeLog = AttendanceLog::factory()->for($completeEmployee)->create([
        'scanned_at' => '2026-03-10 08:00:00',
        'check_out_at' => '2026-03-10 16:30:00',
        'status' => 'on_time',
    ]);

    $missedOutLog = AttendanceLog::factory()->for($missedOutEmployee)->create([
        'scanned_at' => '2026-03-10 08:00:00',
        'check_out_at' => null,
        'status' => 'on_time',
    ]);

    $earlyOutLog = AttendanceLog::factory()->for($earlyOutEmployee)->create([
        'scanned_at' => '2026-03-10 08:00:00',
        'check_out_at' => '2026-03-10 13:00:00',
        'status' => 'on_time',
    ]);

    $this->artisan('attendance:mark-incomplete-absent', ['--date' => '2026-03-10'])
        ->assertSuccessful();

    expect($completeLog->fresh()->status)->toBe('on_time')
        ->and($missedOutLog->fresh()->status)->toBe('alpa')
        ->and($earlyOutLog->fresh()->status)->toBe('alpa');

    $this->assertDatabaseHas('attendance_logs', [
        'employee_id' => $noTapEmployee->id,
        'scanned_date' => '2026-03-10',
        'status' => 'alpa',
        'remarks' => 'Tidak absen di hari ini',
    ]);
});

it('syncs draft payrolls when employee salary or allowance changes without modifying locked payrolls', function (): void {
    $employee = Employee::factory()->create([
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
    ]);

    $draftPayroll = Payroll::factory()->for($employee)->create([
        'month' => 3,
        'year' => 2026,
        'work_days' => 27,
        'late_days' => 1,
        'leave_days' => 0,
        'absent_days' => 1,
        'daily_rate' => 100000,
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
        'overtime_pay' => 0,
        'late_deduction' => 100000,
        'absent_deduction' => 100000,
        'net_salary' => 3100000,
        'status' => 'draft',
    ]);

    $lockedPayroll = Payroll::factory()->for($employee)->create([
        'month' => 2,
        'year' => 2026,
        'work_days' => 28,
        'late_days' => 0,
        'leave_days' => 0,
        'absent_days' => 0,
        'daily_rate' => 100000,
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
        'net_salary' => 3300000,
        'status' => 'locked',
    ]);

    $employee->update([
        'basic_salary' => 5600000,
        'fixed_allowance' => 1000000,
    ]);

    $draftPayroll->refresh();
    $lockedPayroll->refresh();

    expect((float) $draftPayroll->daily_rate)->toBe(200000.0)
        ->and((float) $draftPayroll->basic_salary)->toBe(5600000.0)
        ->and((float) $draftPayroll->fixed_allowance)->toBe(1000000.0)
        ->and((float) $draftPayroll->late_deduction)->toBe(200000.0)
        ->and((float) $draftPayroll->absent_deduction)->toBe(200000.0)
        ->and((float) $draftPayroll->net_salary)->toBe(6200000.0)
        ->and((float) $lockedPayroll->basic_salary)->toBe(2800000.0)
        ->and((float) $lockedPayroll->net_salary)->toBe(3300000.0);
});
