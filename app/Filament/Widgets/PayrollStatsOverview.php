<?php

namespace App\Filament\Widgets;

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\Payroll;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PayrollStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $today = $now->toDateString();

        $totalEmployees = Employee::query()->count();
        $divisionCount = Employee::query()->distinct('division')->count('division');

        $todayLogs = AttendanceLog::query()
            ->where('scanned_date', $today)
            ->get(['status', 'check_out_at']);

        $presentToday = $todayLogs->whereIn('status', ['on_time', 'late'])->count();
        $lateToday = $todayLogs->where('status', 'late')->count();
        $pendingCheckOut = $todayLogs
            ->whereIn('status', ['on_time', 'late'])
            ->whereNull('check_out_at')
            ->count();

        $monthPayrolls = Payroll::query()
            ->where('month', $now->month)
            ->where('year', $now->year)
            ->get(['status', 'net_salary']);

        $draftPayrolls = $monthPayrolls->where('status', 'draft')->count();
        $lockedPayrolls = $monthPayrolls->where('status', 'locked')->count();
        $totalNetSalary = (float) $monthPayrolls->sum('net_salary');

        return [
            Stat::make('Total Karyawan', (string) $totalEmployees)
                ->description("{$divisionCount} divisi operasional aktif")
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->color('success'),

            Stat::make('Hadir Hari Ini', "{$presentToday} / {$totalEmployees}")
                ->description("{$lateToday} terlambat · {$pendingCheckOut} belum pulang")
                ->descriptionIcon(Heroicon::OutlinedFingerPrint)
                ->color($lateToday > 0 ? 'warning' : 'success'),

            Stat::make('Payroll Periode '.sprintf('%02d/%d', $now->month, $now->year), "{$lockedPayrolls} Locked")
                ->description($draftPayrolls > 0 ? "{$draftPayrolls} masih draft (belum dikunci)" : 'Semua slip periode ini terkunci')
                ->descriptionIcon(Heroicon::OutlinedLockClosed)
                ->color($draftPayrolls > 0 ? 'warning' : 'success'),

            Stat::make('Total Gaji Bersih', 'Rp '.number_format($totalNetSalary, 0, ',', '.'))
                ->description('Akumulasi take home pay periode '.sprintf('%02d/%d', $now->month, $now->year))
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('primary'),
        ];
    }
}
