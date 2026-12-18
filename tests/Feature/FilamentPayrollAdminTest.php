<?php

use App\Filament\Resources\AttendanceLogs\Pages\CreateAttendanceLog;
use App\Filament\Resources\AttendanceLogs\Pages\EditAttendanceLog;
use App\Filament\Resources\AttendanceLogs\Pages\ListAttendanceLogs;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Payrolls\Pages\CreatePayroll;
use App\Filament\Resources\Payrolls\Pages\EditPayroll;
use App\Filament\Resources\Payrolls\Pages\ListPayrolls;
use App\Filament\Resources\Payrolls\PayrollResource;
use App\Filament\Widgets\CompanyOverviewWidget;
use App\Filament\Widgets\PayrollStatsOverview;
use App\Filament\Widgets\TodayAttendanceWidget;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        ->assertTableColumnExists('check_out_at')
        ->callAction('simulateFingerprintTap', data: [
            'employee_id' => $employee->id,
            'scanned_at' => '2026-03-10 08:25:00',
        ])
        ->assertHasNoActionErrors()
        ->callAction('simulateFingerprintTap', data: [
            'employee_id' => $employee->id,
            'scanned_at' => '2026-03-10 16:45:00',
        ])
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas('attendance_logs', [
        'employee_id' => $employee->id,
        'scanned_at' => '2026-03-10 08:25:00',
        'check_out_at' => '2026-03-10 16:45:00',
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
        'work_days' => 1,
        'late_days' => 1,
        'absent_days' => 27,
        'net_salary' => 500000,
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

it('recalculates deductions and net salary when editing payroll and renders matching payslip totals', function (): void {
    $employee = Employee::factory()->create([
        'basic_salary' => 4900000,
        'fixed_allowance' => 850000,
    ]);
    $payroll = Payroll::factory()->for($employee)->create([
        'month' => 12,
        'year' => 2026,
        'work_days' => 28,
        'late_days' => 0,
        'leave_days' => 0,
        'absent_days' => 0,
        'daily_rate' => 175000,
        'basic_salary' => 4900000,
        'fixed_allowance' => 850000,
        'overtime_pay' => 0,
        'late_deduction' => 0,
        'absent_deduction' => 0,
        'net_salary' => 5750000,
        'status' => 'draft',
    ]);

    Livewire::test(EditPayroll::class, ['record' => $payroll->getRouteKey()])
        ->fillForm([
            'work_days' => 27,
            'late_days' => 1,
            'leave_days' => 0,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $payroll->refresh();

    expect($payroll->absent_days)->toBe(1)
        ->and((float) $payroll->late_deduction)->toBe(175000.0)
        ->and((float) $payroll->absent_deduction)->toBe(175000.0)
        ->and((float) $payroll->net_salary)->toBe(5400000.0);

    $html = view('pdf.payslip', ['payroll' => $payroll->load('employee')])->render();

    expect($html)
        ->toContain('Rp 5.750.000,00')
        ->toContain('Rp 350.000,00')
        ->toContain('Rp 5.400.000,00');
});

it('displays leave and absent columns and caps work days to days in the selected month', function (): void {
    $payroll = Payroll::factory()->create([
        'month' => 2,
        'year' => 2026,
        'work_days' => 25,
        'leave_days' => 1,
        'absent_days' => 2,
        'status' => 'draft',
    ]);

    Livewire::test(ListPayrolls::class)
        ->assertTableColumnExists('leave_days')
        ->assertTableColumnExists('absent_days')
        ->assertCanSeeTableRecords([$payroll]);

    Livewire::test(EditPayroll::class, ['record' => $payroll->getRouteKey()])
        ->fillForm([
            'month' => 2,
            'year' => 2026,
            'work_days' => 29,
        ])
        ->call('save')
        ->assertHasFormErrors(['work_days' => 'max']);

    Livewire::test(EditPayroll::class, ['record' => $payroll->getRouteKey()])
        ->fillForm([
            'month' => 2,
            'year' => 2026,
            'work_days' => 26,
            'late_days' => 27,
            'leave_days' => 3,
        ])
        ->call('save')
        ->assertHasFormErrors([
            'late_days' => 'max',
            'leave_days' => 'max',
        ]);
});

it('prevents duplicate daily attendance and duplicate payroll period in filament forms', function (): void {
    $employee = Employee::factory()->create();

    AttendanceLog::factory()->for($employee)->create([
        'scanned_at' => '2026-03-10 08:00:00',
        'status' => 'on_time',
    ]);

    Livewire::test(CreateAttendanceLog::class)
        ->fillForm([
            'employee_id' => $employee->id,
            'scanned_at' => '2026-03-10 16:00:00',
            'status' => 'late',
        ])
        ->call('create')
        ->assertHasFormErrors(['scanned_at']);

    Payroll::factory()->for($employee)->create([
        'month' => 3,
        'year' => 2026,
        'status' => 'draft',
    ]);

    Livewire::test(CreatePayroll::class)
        ->fillForm([
            'employee_id' => $employee->id,
            'month' => 3,
            'year' => 2026,
            'work_days' => 20,
            'late_days' => 0,
            'leave_days' => 0,
            'basic_salary' => 2800000,
            'fixed_allowance' => 500000,
            'status' => 'draft',
        ])
        ->call('create')
        ->assertHasFormErrors(['month']);
});

it('protects locked payrolls and syncs draft payrolls during bulk delete actions', function (): void {
    $employee = Employee::factory()->create([
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
    ]);

    $draftPayroll = Payroll::factory()->for($employee)->create([
        'month' => 3,
        'year' => 2026,
        'work_days' => 1,
        'late_days' => 0,
        'leave_days' => 0,
        'absent_days' => 27,
        'net_salary' => 600000,
        'status' => 'draft',
    ]);

    $lockedPayroll = Payroll::factory()->for($employee)->create([
        'month' => 4,
        'year' => 2026,
        'status' => 'locked',
    ]);

    $log = AttendanceLog::factory()->for($employee)->create([
        'scanned_at' => '2026-03-10 08:00:00',
        'status' => 'on_time',
    ]);

    Livewire::test(ListAttendanceLogs::class)
        ->selectTableRecords([$log->getKey()])
        ->callAction(TestAction::make('delete')->table()->bulk())
        ->assertHasNoActionErrors();

    $draftPayroll->refresh();
    expect($draftPayroll->work_days)->toBe(0)
        ->and($draftPayroll->absent_days)->toBe(28)
        ->and((float) $draftPayroll->net_salary)->toBe(500000.0);

    Livewire::test(ListPayrolls::class)
        ->selectTableRecords([$draftPayroll->getKey(), $lockedPayroll->getKey()])
        ->callAction(TestAction::make('delete')->table()->bulk());

    expect(Payroll::find($draftPayroll->id))->toBeNull()
        ->and(Payroll::find($lockedPayroll->id))->not->toBeNull();
});

it('automatically sets status to alpa when check_out_at before 16:30 WIB is saved manually in filament', function (): void {
    $employee = Employee::factory()->create([
        'basic_salary' => 2800000,
        'fixed_allowance' => 500000,
    ]);

    $payroll = Payroll::factory()->for($employee)->create([
        'month' => 3,
        'year' => 2026,
        'work_days' => 1,
        'late_days' => 0,
        'leave_days' => 0,
        'absent_days' => 27,
        'net_salary' => 600000,
        'status' => 'draft',
    ]);

    $log = AttendanceLog::factory()->for($employee)->create([
        'scanned_at' => '2026-03-10 08:00:00',
        'check_out_at' => '2026-03-10 17:00:00',
        'status' => 'on_time',
        'remarks' => null,
    ]);

    Livewire::test(EditAttendanceLog::class, ['record' => $log->getRouteKey()])
        ->fillForm([
            'check_out_at' => '2026-03-10 14:00:00',
            'status' => 'on_time',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $log->refresh();
    $payroll->refresh();

    expect($log->status)->toBe('alpa')
        ->and($log->remarks)->toBe('Pulang sebelum jam pulang (< 16:30 WIB)')
        ->and($payroll->work_days)->toBe(0)
        ->and($payroll->absent_days)->toBe(28)
        ->and((float) $payroll->net_salary)->toBe(500000.0);
});

it('bulk locks selected draft payrolls and skips already locked records', function (): void {
    $draftA = Payroll::factory()->create(['status' => 'draft']);
    $draftB = Payroll::factory()->create(['status' => 'draft']);
    $alreadyLocked = Payroll::factory()->create(['status' => 'locked']);

    Livewire::test(ListPayrolls::class)
        ->selectTableRecords([$draftA->getKey(), $draftB->getKey(), $alreadyLocked->getKey()])
        ->callAction(TestAction::make('lockSelectedPayrolls')->table()->bulk())
        ->assertHasNoActionErrors();

    expect($draftA->fresh()->status)->toBe('locked')
        ->and($draftB->fresh()->status)->toBe('locked')
        ->and($alreadyLocked->fresh()->status)->toBe('locked');
});

it('bulk locks all draft payrolls for a chosen month and year from header action', function (): void {
    $marchDraft = Payroll::factory()->create(['month' => 3, 'year' => 2026, 'status' => 'draft']);
    $aprilDraft = Payroll::factory()->create(['month' => 4, 'year' => 2026, 'status' => 'draft']);

    Livewire::test(ListPayrolls::class)
        ->callAction('bulkLockPayroll', data: [
            'month' => 3,
            'year' => 2026,
        ])
        ->assertHasNoActionErrors();

    expect($marchDraft->fresh()->status)->toBe('locked')
        ->and($aprilDraft->fresh()->status)->toBe('draft');
});

it('renders PT Sinar Tani branded dashboard, mobile navigation, and portal home page', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('PT Sinar Tani')
        ->assertSee('Peternakan Ayam Petelur');

    $this->get('/admin')
        ->assertOk()
        ->assertSee('PT Sinar Tani')
        ->assertSee('Peternakan Ayam Petelur')
        ->assertSee('Navigasi utama mobile');

    Livewire::test(CompanyOverviewWidget::class)->assertOk();
    Livewire::test(PayrollStatsOverview::class)->assertOk();
    Livewire::test(TodayAttendanceWidget::class)->assertOk();
});

it('downloads employee csv template and imports valid batch csv including semicolon delimiter', function (): void {
    Storage::fake('local');

    Livewire::test(ListEmployees::class)
        ->callAction('downloadCsvTemplate')
        ->assertHasNoActionErrors()
        ->assertFileDownloaded('template-karyawan.csv', contentType: 'text/csv; charset=UTF-8');

    $csvContent = "\xEF\xBB\xBFnip;name;division;basic_salary;fixed_allowance;fingerprint_id\n"
        ."ST-0101;Rina Wulandari;Kandang Layer;3500000;500000;FP101\n"
        ."ST-0102;Dedi Kurniawan;Gudang Pakan;3200000;;FP102\n";

    $file = UploadedFile::fake()->createWithContent('karyawan.csv', $csvContent);

    Livewire::test(ListEmployees::class)
        ->callAction('importCsv', data: [
            'csv_file' => $file,
        ])
        ->assertHasNoActionErrors()
        ->assertNotified('Impor karyawan berhasil');

    $this->assertDatabaseHas('employees', [
        'nip' => 'ST-0101',
        'name' => 'Rina Wulandari',
        'division' => 'Kandang Layer',
        'basic_salary' => 3500000,
        'fixed_allowance' => 500000,
        'fingerprint_id' => 'FP101',
    ]);

    $this->assertDatabaseHas('employees', [
        'nip' => 'ST-0102',
        'name' => 'Dedi Kurniawan',
        'fixed_allowance' => 0,
        'fingerprint_id' => 'FP102',
    ]);
});

it('rolls back entire batch import when csv contains duplicate or invalid rows', function (): void {
    Storage::fake('local');

    Employee::factory()->create([
        'nip' => 'ST-0200',
        'fingerprint_id' => 'FP200',
    ]);

    $csvContent = "nip,name,division,basic_salary,fixed_allowance,fingerprint_id\n"
        ."ST-0201,Valid User,Distribusi,3500000,500000,FP201\n"
        ."ST-0200,Duplicate Nip,Distribusi,3500000,500000,FP202\n";

    $file = UploadedFile::fake()->createWithContent('invalid.csv', $csvContent);

    Livewire::test(ListEmployees::class)
        ->callAction('importCsv', data: [
            'csv_file' => $file,
        ])
        ->assertHasNoActionErrors()
        ->assertNotified('Impor CSV dibatalkan');

    $this->assertDatabaseMissing('employees', [
        'nip' => 'ST-0201',
    ]);
});
