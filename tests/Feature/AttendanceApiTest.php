<?php

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('records on_time attendance for scans up to 08:15 WIB', function (): void {
    $employee = Employee::factory()->create(['fingerprint_id' => 'FP001']);

    $response = $this->postJson('/api/v1/attendance/push', [
        'fingerprint_id' => 'FP001',
        'timestamp' => '2026-03-10 08:15:00',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.attendance_log.status', 'on_time')
        ->assertJsonPath('data.attendance_log.scanned_at', '2026-03-10 08:15:00')
        ->assertJsonPath('data.employee.fingerprint_id', 'FP001')
        ->assertJsonPath('data.employee.nip', $employee->nip);

    $this->assertDatabaseHas('attendance_logs', [
        'employee_id' => $employee->id,
        'scanned_at' => '2026-03-10 08:15:00',
        'status' => 'on_time',
    ]);
});

it('records late attendance for scans after 08:15 WIB', function (): void {
    $employee = Employee::factory()->create(['fingerprint_id' => 'FP002']);

    $response = $this->postJson('/api/v1/attendance/push', [
        'fingerprint_id' => 'FP002',
        'timestamp' => '2026-03-10 08:16:00',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.attendance_log.status', 'late')
        ->assertJsonPath('data.employee.id', $employee->id);

    $this->assertDatabaseHas('attendance_logs', [
        'employee_id' => $employee->id,
        'scanned_at' => '2026-03-10 08:16:00',
        'status' => 'late',
    ]);
});

it('returns 404 when fingerprint_id is not registered', function (): void {
    $this->postJson('/api/v1/attendance/push', [
        'fingerprint_id' => 'FP999',
        'timestamp' => '2026-03-10 08:05:00',
    ])->assertNotFound()
        ->assertJson(['message' => 'Employee not found.']);
});

it('validates fingerprint_id and timestamp format', function (): void {
    $this->postJson('/api/v1/attendance/push', [
        'fingerprint_id' => '',
        'timestamp' => '2026/03/10 08:00',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['fingerprint_id', 'timestamp']);
});

it('marks early check-out before 16:30 WIB as alpa and allows valid check-out from 16:30 WIB', function (): void {
    $earlyEmployee = Employee::factory()->create(['fingerprint_id' => 'FP003']);
    $normalEmployee = Employee::factory()->create(['fingerprint_id' => 'FP004']);

    $this->postJson('/api/v1/attendance/push', [
        'fingerprint_id' => 'FP003',
        'timestamp' => '2026-03-10 08:05:00',
    ])->assertOk()
        ->assertJsonPath('data.type', 'check_in')
        ->assertJsonPath('data.attendance_log.status', 'on_time')
        ->assertJsonPath('data.attendance_log.check_out_at', null);

    $this->postJson('/api/v1/attendance/push', [
        'fingerprint_id' => 'FP003',
        'timestamp' => '2026-03-10 13:00:00',
    ])->assertOk()
        ->assertJsonPath('data.type', 'early_check_out')
        ->assertJsonPath('data.attendance_log.status', 'alpa')
        ->assertJsonPath('data.attendance_log.check_out_at', '2026-03-10 13:00:00');

    $this->postJson('/api/v1/attendance/push', [
        'fingerprint_id' => 'FP004',
        'timestamp' => '2026-03-10 08:05:00',
    ])->assertOk();

    $this->postJson('/api/v1/attendance/push', [
        'fingerprint_id' => 'FP004',
        'timestamp' => '2026-03-10 16:30:00',
    ])->assertOk()
        ->assertJsonPath('data.type', 'check_out')
        ->assertJsonPath('data.attendance_log.status', 'on_time')
        ->assertJsonPath('data.attendance_log.check_out_at', '2026-03-10 16:30:00');

    $this->postJson('/api/v1/attendance/push', [
        'fingerprint_id' => 'FP004',
        'timestamp' => '2026-03-10 17:00:00',
    ])->assertStatus(409)
        ->assertJsonPath('message', 'Employee has already completed check-in and check-out for this date.');

    $this->postJson('/api/v1/attendance/push', [
        'fingerprint_id' => 'FP004',
        'timestamp' => '2026-03-11 08:15:01',
    ])->assertOk()
        ->assertJsonPath('data.type', 'check_in')
        ->assertJsonPath('data.attendance_log.status', 'late');

    expect($earlyEmployee->attendanceLogs()->count())->toBe(1)
        ->and($normalEmployee->attendanceLogs()->count())->toBe(2);
});
