<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('attendance_logs', function (Blueprint $table): void {
            $table->date('scanned_date')->nullable()->after('scanned_at');
        });

        $seenKeys = [];
        $duplicateIds = [];

        $rows = DB::table('attendance_logs')
            ->select(['id', 'employee_id', 'scanned_at'])
            ->orderBy('scanned_at')
            ->orderBy('id')
            ->get();

        foreach ($rows as $row) {
            $scannedDate = CarbonImmutable::parse($row->scanned_at)->toDateString();
            $key = "{$row->employee_id}:{$scannedDate}";

            if (isset($seenKeys[$key])) {
                $duplicateIds[] = $row->id;

                continue;
            }

            $seenKeys[$key] = true;

            DB::table('attendance_logs')
                ->where('id', $row->id)
                ->update(['scanned_date' => $scannedDate]);
        }

        if ($duplicateIds !== []) {
            DB::table('attendance_logs')->whereIn('id', $duplicateIds)->delete();
        }

        Schema::table('attendance_logs', function (Blueprint $table): void {
            $table->date('scanned_date')->nullable(false)->change();
            $table->unique(['employee_id', 'scanned_date'], 'attendance_logs_employee_date_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_logs', function (Blueprint $table): void {
            $table->dropUnique('attendance_logs_employee_date_unique');
            $table->dropColumn('scanned_date');
        });
    }
};
