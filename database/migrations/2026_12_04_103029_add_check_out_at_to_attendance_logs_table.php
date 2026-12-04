<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const string CONSTRAINT_NAME = 'chk_attendance_logs_check_out_after_scan';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('attendance_logs', function (Blueprint $table): void {
            $table->dateTime('check_out_at')->nullable()->after('scanned_at');
        });

        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            DB::unprepared(<<<SQL
                CREATE TRIGGER {$this->triggerName('insert')}
                BEFORE INSERT ON attendance_logs
                FOR EACH ROW
                WHEN NEW.check_out_at IS NOT NULL AND NEW.check_out_at <= NEW.scanned_at
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: {$this->constraintName()}');
                END;
            SQL);

            DB::unprepared(<<<SQL
                CREATE TRIGGER {$this->triggerName('update')}
                BEFORE UPDATE ON attendance_logs
                FOR EACH ROW
                WHEN NEW.check_out_at IS NOT NULL AND NEW.check_out_at <= NEW.scanned_at
                BEGIN
                    SELECT RAISE(ABORT, 'CHECK constraint failed: {$this->constraintName()}');
                END;
            SQL);

            return;
        }

        DB::statement("ALTER TABLE attendance_logs ADD CONSTRAINT {$this->constraintName()} CHECK (check_out_at IS NULL OR check_out_at > scanned_at)");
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
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE attendance_logs DROP CHECK {$this->constraintName()}");
        } else {
            DB::statement("ALTER TABLE attendance_logs DROP CONSTRAINT {$this->constraintName()}");
        }

        Schema::table('attendance_logs', function (Blueprint $table): void {
            $table->dropColumn('check_out_at');
        });
    }

    private function constraintName(): string
    {
        return self::CONSTRAINT_NAME;
    }

    private function triggerName(string $event): string
    {
        return self::CONSTRAINT_NAME.'_'.$event;
    }
};
