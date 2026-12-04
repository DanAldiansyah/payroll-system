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
