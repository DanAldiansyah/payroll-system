<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceRequest;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class AttendanceApiController extends Controller
{
    private const string LATE_CUTOFF_TIME = '08:15';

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
        $status = $scannedAt->format('H:i') > self::LATE_CUTOFF_TIME ? 'late' : 'on_time';

        $attendanceLog = $employee->attendanceLogs()->create([
            'scanned_at' => $scannedAt,
            'status' => $status,
        ]);

        return response()->json([
            'message' => 'Attendance logged successfully.',
            'data' => [
                'attendance_log' => [
                    'id' => $attendanceLog->id,
                    'employee_id' => $attendanceLog->employee_id,
                    'scanned_at' => $attendanceLog->scanned_at->format('Y-m-d H:i:s'),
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
            ],
        ], 200);
    }
}
