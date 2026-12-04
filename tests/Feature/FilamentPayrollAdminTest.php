<?php

use App\Filament\Resources\AttendanceLogs\Pages\ListAttendanceLogs;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Payrolls\Pages\ListPayrolls;
use App\Filament\Resources\Payrolls\PayrollResource;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

it('renders employee, attendance log, and payroll resource tables', function (): void {
    Livewire::test(ListEmployees::class)->assertOk();
    Livewire::test(ListAttendanceLogs::class)->assertOk();
    Livewire::test(ListPayrolls::class)->assertOk();
});

it('simulates fingerprint tap via AttendanceApiController from filament action', function (): void {
    $employee = Employee::factory()->create(['fingerprint_id' => 'FP001']);

    Livewire::test(ListAttendanceLogs::class)
        ->callAction('simulateFingerprintTap', data: [
            'employee_id' => $employee->id,
            'scanned_at' => '2026-03-10 08:25:00',
        ])
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas('attendance_logs', [
        'employee_id' => $employee->id,
        'scanned_at' => '2026-03-10 08:25:00',
        'status' => 'late',
    ]);
});

it('bulk calculates payrolls for all employees and skips locked records', function (): void {
    $draftEmployee = Employee::factory()->create([
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
    ]);
    $lockedEmployee = Employee::factory()->create([
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
    ]);

    AttendanceLog::factory()->for($draftEmployee)->create([
        'scanned_at' => CarbonImmutable::create(2026, 3, 1, 8, 30, 0),
        'status' => 'late',
    ]);

    $lockedPayroll = Payroll::factory()->for($lockedEmployee)->create([
        'month' => 3,
        'year' => 2026,
        'net_salary' => 9999999,
        'status' => 'locked',
    ]);

    Livewire::test(ListPayrolls::class)
        ->callAction('bulkCalculatePayroll', data: [
            'month' => 3,
            'year' => 2026,
        ])
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas('payrolls', [
        'employee_id' => $draftEmployee->id,
        'month' => 3,
        'year' => 2026,
        'late_days' => 1,
        'net_salary' => 3200000,
        'status' => 'draft',
    ]);

    expect((float) $lockedPayroll->fresh()->net_salary)->toBe(9999999.0);
});

it('locks payroll and prevents further editing', function (): void {
    $payroll = Payroll::factory()->create(['status' => 'draft']);

    expect(PayrollResource::canEdit($payroll))->toBeTrue();

    Livewire::test(ListPayrolls::class)
        ->callAction(TestAction::make('lockPayroll')->table($payroll))
        ->assertHasNoActionErrors();

    $payroll->refresh();

    expect($payroll->status)->toBe('locked')
        ->and(PayrollResource::canEdit($payroll))->toBeFalse();
});

it('downloads employee payslip as pdf', function (): void {
    $employee = Employee::factory()->create([
        'nip' => 'ST-0001',
        'name' => 'Budi Santoso',
        'division' => 'Produksi',
    ]);
    $payroll = Payroll::factory()->for($employee)->create([
        'month' => 3,
        'year' => 2026,
        'basic_salary' => 3500000,
        'fixed_allowance' => 500000,
        'net_salary' => 4000000,
    ]);

    Livewire::test(ListPayrolls::class)
        ->callAction(TestAction::make('downloadPayslip')->table($payroll))
        ->assertHasNoActionErrors()
        ->assertFileDownloaded('slip-gaji-ST-0001-2026-03.pdf', contentType: 'application/pdf');
});

it('exports payroll summary to csv for bank transfer', function (): void {
    $employee = Employee::factory()->create([
        'nip' => 'ST-0002',
        'name' => 'Siti Aminah',
    ]);
    Payroll::factory()->for($employee)->create([
        'month' => 3,
        'year' => 2026,
        'net_salary' => 6600000,
    ]);

    Livewire::test(ListPayrolls::class)
        ->callAction('exportCsv', data: [
            'month' => 3,
            'year' => 2026,
        ])
        ->assertHasNoActionErrors()
        ->assertFileDownloaded(
            content: "\xEF\xBB\xBF\"Nama Karyawan\",NIP,\"Total Gaji Bersih\"\n\"Siti Aminah\",ST-0002,6600000.00\n",
            contentType: 'text/csv; charset=UTF-8',
        );
});
