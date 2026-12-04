<?php

namespace App\Console\Commands;

use App\Services\PayrollCalculatorService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class MarkIncompleteAttendanceAbsent extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:mark-incomplete-absent {--date= : Tanggal target (Y-m-d), default hari ini WIB}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ubah karyawan yang pulang sebelum 16:30 WIB, tidak tap pulang, atau tidak tap sama sekali menjadi alpa';

    /**
     * Execute the console command.
     */
    public function handle(PayrollCalculatorService $calculator): int
    {
        $dateOption = $this->option('date');
        $targetDate = filled($dateOption)
            ? CarbonImmutable::createFromFormat('Y-m-d', (string) $dateOption, 'Asia/Jakarta')
            : CarbonImmutable::now('Asia/Jakarta');

        $affected = $calculator->markIncompleteLogsAsAbsent($targetDate, createMissingForDate: true);

        $this->info("Selesai: {$affected} catatan presensi ditandai alpa untuk tanggal {$targetDate->toDateString()}.");

        return self::SUCCESS;
    }
}
