<?php

namespace App\Filament\Resources\Payrolls\Tables;

use App\Models\Payroll;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.name')
                    ->label('Karyawan')
                    ->description(fn (Payroll $record): string => sprintf(
                        '%02d/%d, %d kerja, %d telat, %d alpa',
                        $record->month,
                        $record->year,
                        $record->work_days,
                        $record->late_days,
                        $record->absent_days,
                    ))
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('period')
                    ->label('Periode')
                    ->state(fn (Payroll $record): string => sprintf('%02d/%d', $record->month, $record->year))
                    ->visibleFrom('md'),
                TextColumn::make('work_days')
                    ->label('Hari Kerja')
                    ->numeric()
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('late_days')
                    ->label('Terlambat')
                    ->numeric()
                    ->sortable()
                    ->visibleFrom('lg'),
                TextColumn::make('overtime_days')
                    ->label('Lembur')
                    ->numeric()
                    ->sortable()
                    ->visibleFrom('lg'),
                TextColumn::make('leave_days')
                    ->label('Cuti')
                    ->numeric()
                    ->sortable()
                    ->visibleFrom('xl'),
                TextColumn::make('absent_days')
                    ->label('Alpa')
                    ->numeric()
                    ->sortable()
                    ->visibleFrom('lg'),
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
                Action::make('downloadPayslip')
                    ->label('Unduh Slip Gaji PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('info')
                    ->action(function (Payroll $record): StreamedResponse {
                        $record->loadMissing('employee');
                        $pdf = Pdf::loadView('pdf.payslip', ['payroll' => $record]);
                        $filename = sprintf(
                            'slip-gaji-%s-%d-%02d.pdf',
                            $record->employee->nip,
                            $record->year,
                            $record->month,
                        );

                        return response()->streamDownload(
                            function () use ($pdf): void {
                                echo $pdf->output();
                            },
                            $filename,
                            ['Content-Type' => 'application/pdf'],
                        );
                    }),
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
                    BulkAction::make('lockSelectedPayrolls')
                        ->label('Lock Payroll Terpilih')
                        ->icon(Heroicon::OutlinedLockClosed)
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Kunci Data Payroll Terpilih')
                        ->modalDescription('Semua data payroll berstatus draft yang dipilih akan dikunci dan tidak dapat diubah lagi. Lanjutkan?')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records): void {
                            $locked = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if (! $record instanceof Payroll || $record->status === 'locked') {
                                    $skipped++;

                                    continue;
                                }

                                $record->update(['status' => 'locked']);
                                $locked++;
                            }

                            Notification::make()
                                ->title('Kunci payroll massal selesai')
                                ->body("{$locked} payroll dikunci, {$skipped} sudah terkunci dilewati.")
                                ->success()
                                ->send();
                        }),
                    DeleteBulkAction::make()
                        ->fetchSelectedRecords(),
                ]),
            ]);
    }
}
