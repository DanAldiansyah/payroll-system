<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceRequest;
use App\Models\AttendanceLog;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;

class AttendanceApiController extends Controller
{
    private const string LATE_CUTOFF_TIME = '08:15:00';

    private const string CHECK_OUT_EARLIEST_TIME = '16:30:00';

    public function push(StoreAttendanceRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $employee = Employee::where('fingerprint_id', $validated['fingerprint_id'])->first();

        if (! $employee) {
            return response()->json([
                'message' => 'Employee not found.',
            ], 404);
        }

        $scannedAt = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $validated['timestamp'], 'Asia/Jakarta');
        $scannedDate = $scannedAt->toDateString();

        $existingLog = $employee->attendanceLogs()
            ->where('scanned_date', $scannedDate)
            ->first();

        if ($existingLog !== null) {
            return $this->handleCheckOut($existingLog, $employee, $scannedAt);
        }

        $status = $scannedAt->format('H:i:s') > self::LATE_CUTOFF_TIME ? 'late' : 'on_time';

        try {
            $attendanceLog = $employee->attendanceLogs()->create([
                'scanned_at' => $scannedAt,
                'status' => $status,
            ]);
        } catch (UniqueConstraintViolationException) {
            $existingLog = $employee->attendanceLogs()
                ->where('scanned_date', $scannedDate)
                ->first();

            if ($existingLog !== null) {
                return $this->handleCheckOut($existingLog, $employee, $scannedAt);
            }

            return response()->json([
                'message' => 'Employee has already logged attendance for this date.',
            ], 409);
        }

        return $this->successResponse('Check-in logged successfully.', 'check_in', $attendanceLog, $employee);
    }

    private function handleCheckOut(AttendanceLog $existingLog, Employee $employee, CarbonImmutable $scannedAt): JsonResponse
    {
        if (in_array($existingLog->status, ['cuti', 'alpa'], true)) {
            return response()->json([
                'message' => 'Employee is marked as cuti or alpa for this date.',
                'data' => $this->payloadData($existingLog, $employee),
            ], 409);
        }

        if ($existingLog->check_out_at !== null) {
            return response()->json([
                'message' => 'Employee has already completed check-in and check-out for this date.',
                'data' => $this->payloadData($existingLog, $employee),
            ], 409);
        }

        if ($scannedAt->format('Y-m-d H:i:s') <= $existingLog->scanned_at->format('Y-m-d H:i:s')) {
            return response()->json([
                'message' => 'Check-out time must be after check-in time.',
                'data' => $this->payloadData($existingLog, $employee),
            ], 422);
        }

        if ($scannedAt->format('H:i:s') < self::CHECK_OUT_EARLIEST_TIME) {
            $existingLog->update([
                'check_out_at' => $scannedAt,
                'status' => 'alpa',
                'remarks' => $existingLog->remarks ?: 'Pulang sebelum jam pulang (< 16:30 WIB)',
            ]);

            return $this->successResponse(
                'Early check-out recorded; attendance marked as alpa.',
                'early_check_out',
                $existingLog->fresh(),
                $employee,
            );
        }

        $existingLog->update([
            'check_out_at' => $scannedAt,
        ]);

        return $this->successResponse('Check-out logged successfully.', 'check_out', $existingLog->fresh(), $employee);
    }

    private function successResponse(string $message, string $type, AttendanceLog $attendanceLog, Employee $employee): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => [
                'type' => $type,
                ...$this->payloadData($attendanceLog, $employee),
            ],
        ], 200);
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadData(AttendanceLog $attendanceLog, Employee $employee): array
    {
        return [
            'attendance_log' => [
                'id' => $attendanceLog->id,
                'employee_id' => $attendanceLog->employee_id,
                'scanned_at' => $attendanceLog->scanned_at->format('Y-m-d H:i:s'),
                'check_out_at' => $attendanceLog->check_out_at?->format('Y-m-d H:i:s'),
                'status' => $attendanceLog->status,
                'remarks' => $attendanceLog->remarks,
            ],
            'employee' => [
                'id' => $employee->id,
                'nip' => $employee->nip,
                'name' => $employee->name,
                'division' => $employee->division,
                'fingerprint_id' => $employee->fingerprint_id,
            ],
        ];
    }
}
