<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const string LEGACY_UTC_CUTOFF = '2026-12-04 12:00:00';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $tables = [
                'users' => ['email_verified_at', 'created_at', 'updated_at'],
                'employees' => ['created_at', 'updated_at'],
                'attendance_logs' => ['created_at', 'updated_at'],
                'payrolls' => ['created_at', 'updated_at'],
            ];

            foreach ($tables as $table => $columns) {
                $rows = DB::table($table)
                    ->where('created_at', '<', self::LEGACY_UTC_CUTOFF)
                    ->get(['id', ...$columns]);

                foreach ($rows as $row) {
                    $updates = [];

                    foreach ($columns as $column) {
                        if ($row->{$column} !== null) {
                            $updates[$column] = CarbonImmutable::parse((string) $row->{$column})
                                ->addHours(7)
                                ->format('Y-m-d H:i:s');
                        }
                    }

                    if ($updates !== []) {
                        DB::table($table)
                            ->where('id', $row->id)
                            ->update($updates);
                    }
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * Data conversion from legacy UTC to WIB is intentionally not reversed to avoid
     * shifting timestamps that were already created in WIB.
     */
    public function down(): void
    {
        //
    }
};
