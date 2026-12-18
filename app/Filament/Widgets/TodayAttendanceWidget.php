<?php

namespace App\Filament\Widgets;

use App\Models\AttendanceLog;
use Carbon\CarbonImmutable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TodayAttendanceWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $today = CarbonImmutable::now('Asia/Jakarta');

        return $table
            ->heading('Presensi Hari Ini ('.$today->format('d M Y').')')
            ->query(fn (): Builder => AttendanceLog::query()
                ->with('employee')
                ->where('scanned_date', $today->toDateString())
                ->latest('scanned_at'))
            ->columns([
                TextColumn::make('employee.name')
                    ->label('Karyawan')
                    ->description(fn (AttendanceLog $record): string => $record->employee?->division ?? '')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('scanned_at')
                    ->label('Masuk')
                    ->dateTime('H:i')
                    ->description(fn (AttendanceLog $record): string => $record->check_out_at
                        ? 'Pulang '.$record->check_out_at->format('H:i')
                        : 'Belum pulang'),
                TextColumn::make('check_out_at')
                    ->label('Pulang')
                    ->dateTime('H:i:s')
                    ->placeholder('Belum pulang')
                    ->visibleFrom('md'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'on_time' => 'success',
                        'late' => 'warning',
                        'alpa' => 'danger',
                        'cuti' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('remarks')
                    ->label('Keterangan')
                    ->placeholder('-')
                    ->limit(36)
                    ->visibleFrom('lg'),
            ])
            ->emptyStateHeading('Belum ada presensi hari ini')
            ->emptyStateDescription('Data tap masuk dan pulang karyawan hari ini akan muncul di sini.')
            ->paginated([5, 10, 25]);
    }
}
