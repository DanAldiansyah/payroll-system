<?php

namespace App\Filament\Resources\AttendanceLogs\Tables;

use App\Models\AttendanceLog;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AttendanceLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.name')
                    ->label('Nama Karyawan')
                    ->description(fn (AttendanceLog $record): string => $record->employee?->division ?? '')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('scanned_at')
                    ->label('Jam Masuk')
                    ->dateTime('d M Y H:i:s')
                    ->description(fn (AttendanceLog $record): string => $record->check_out_at
                        ? 'Pulang '.$record->check_out_at->format('H:i')
                        : 'Belum pulang')
                    ->sortable(),
                TextColumn::make('check_out_at')
                    ->label('Jam Pulang')
                    ->dateTime('d M Y H:i:s')
                    ->placeholder('Belum Pulang')
                    ->sortable()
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
                    ->limit(40)
                    ->visibleFrom('lg'),
            ])
            ->defaultSort('scanned_at', 'desc')
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->fetchSelectedRecords(),
                ]),
            ]);
    }
}
