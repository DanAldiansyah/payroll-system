<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AttendanceLogs\AttendanceLogResource;
use App\Filament\Resources\Payrolls\PayrollResource;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;

class CompanyOverviewWidget extends Widget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.company-overview-widget';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $days = [
            0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
            4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
        ];
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return [
            'todayLabel' => sprintf(
                '%s, %d %s %d',
                $days[$now->dayOfWeek] ?? '',
                $now->day,
                $months[$now->month] ?? $now->month,
                $now->year,
            ),
            'attendanceUrl' => AttendanceLogResource::getUrl('index'),
            'payrollUrl' => PayrollResource::getUrl('index'),
            'userName' => auth()->user()?->name ?? 'Admin HRD',
        ];
    }
}
