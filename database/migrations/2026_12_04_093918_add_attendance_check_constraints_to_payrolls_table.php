<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const string CONSTRAINT_NAME = 'chk_payrolls_attendance_bounds';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->normalizeInvalidRows();

        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            $condition = $this->checkExpression('NEW.');

            DB::unprepared(<<<SQL
                CREATE TRIGGER {$this->triggerName('insert')}
                BEFORE INSERT ON payrolls
                FOR EACH ROW
                WHEN NOT ({$condition})
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: {$this->constraintName()}');
                END;
            SQL);

            DB::unprepared(<<<SQL
                CREATE TRIGGER {$this->triggerName('update')}
                BEFORE UPDATE ON payrolls
                FOR EACH ROW
                WHEN NOT ({$condition})
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: {$this->constraintName()}');
                END;
            SQL);

            return;
        }

        DB::statement("ALTER TABLE payrolls ADD CONSTRAINT {$this->constraintName()} CHECK ({$this->checkExpression()})");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            DB::unprepared("DROP TRIGGER IF EXISTS {$this->triggerName('insert')}");
            DB::unprepared("DROP TRIGGER IF EXISTS {$this->triggerName('update')}");

            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE payrolls DROP CHECK {$this->constraintName()}");

            return;
        }

        DB::statement("ALTER TABLE payrolls DROP CONSTRAINT {$this->constraintName()}");
    }

    private function constraintName(): string
    {
        return self::CONSTRAINT_NAME;
    }

    private function triggerName(string $event): string
    {
        return self::CONSTRAINT_NAME.'_'.$event;
    }

    private function normalizeInvalidRows(): void
    {
        $rows = DB::table('payrolls')
            ->select(['id', 'month', 'year', 'work_days', 'late_days', 'leave_days'])
            ->get();

        foreach ($rows as $row) {
            $month = max(1, min(12, (int) $row->month));
            $daysInMonth = CarbonImmutable::create((int) $row->year, $month, 1)->daysInMonth;
            $workDays = max(0, min((int) $row->work_days, $daysInMonth));
            $lateDays = max(0, min((int) $row->late_days, $workDays));
            $leaveDays = max(0, min((int) $row->leave_days, $daysInMonth - $workDays));

            if (
                $month !== (int) $row->month
                || $workDays !== (int) $row->work_days
                || $lateDays !== (int) $row->late_days
                || $leaveDays !== (int) $row->leave_days
            ) {
                DB::table('payrolls')
                    ->where('id', $row->id)
                    ->update([
                        'month' => $month,
                        'work_days' => $workDays,
                        'late_days' => $lateDays,
                        'leave_days' => $leaveDays,
                    ]);
            }
        }
    }

    private function checkExpression(string $prefix = ''): string
    {
        return <<<SQL
            {$prefix}month BETWEEN 1 AND 12
            AND {$prefix}work_days >= 0
            AND {$prefix}late_days >= 0
            AND {$prefix}leave_days >= 0
            AND {$prefix}late_days <= {$prefix}work_days
            AND {$prefix}work_days + {$prefix}leave_days <= (
                CASE
                    WHEN {$prefix}month IN (4, 6, 9, 11) THEN 30
                    WHEN {$prefix}month = 2 THEN
                        CASE
                            WHEN ({$prefix}year % 4 = 0 AND {$prefix}year % 100 != 0) OR ({$prefix}year % 400 = 0) THEN 29
                            ELSE 28
                        END
                    ELSE 31
                END
            )
        SQL;
    }
};
