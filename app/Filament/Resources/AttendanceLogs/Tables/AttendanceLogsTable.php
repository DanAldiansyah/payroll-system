<?php

namespace App\Filament\Resources\AttendanceLogs\Tables;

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
                    ->searchable()
                    ->sortable(),
                TextColumn::make('scanned_at')
                    ->label('Jam Masuk')
                    ->dateTime('d M Y H:i:s')
                    ->sortable(),
                TextColumn::make('check_out_at')
                    ->label('Jam Pulang')
                    ->dateTime('d M Y H:i:s')
                    ->placeholder('Belum Pulang')
                    ->sortable(),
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
                    ->limit(40),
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
