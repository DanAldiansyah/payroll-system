<?php

namespace App\Filament\Resources\Payrolls\Tables;

use App\Models\Payroll;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PayrollsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.name')
                    ->label('Karyawan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('period')
                    ->label('Periode')
                    ->state(fn (Payroll $record): string => sprintf('%02d/%d', $record->month, $record->year)),
                TextColumn::make('work_days')
                    ->label('Hari Kerja')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('late_days')
                    ->label('Terlambat')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('overtime_days')
                    ->label('Lembur')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('net_salary')
                    ->label('Gaji Bersih')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'warning',
                        'locked' => 'success',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('year', 'desc')
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Payroll $record): bool => $record->status !== 'locked'),
                Action::make('lockPayroll')
                    ->label('Lock Payroll')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Kunci Data Payroll')
                    ->modalDescription('Data payroll yang dikunci tidak dapat diubah lagi. Lanjutkan?')
                    ->visible(fn (Payroll $record): bool => $record->status === 'draft')
                    ->action(function (Payroll $record): void {
                        $record->update(['status' => 'locked']);

                        Notification::make()
                            ->title('Payroll berhasil dikunci')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
