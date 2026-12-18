<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Models\Employee;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nip')
                    ->label('NIP')
                    ->searchable()
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('name')
                    ->label('Nama Karyawan')
                    ->description(fn (Employee $record): string => "{$record->nip}, {$record->division}")
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('division')
                    ->label('Divisi')
                    ->searchable()
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('fingerprint_id')
                    ->label('Fingerprint ID')
                    ->searchable()
                    ->visibleFrom('lg'),
                TextColumn::make('basic_salary')
                    ->label('Gaji Pokok')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('fixed_allowance')
                    ->label('Tunjangan Tetap')
                    ->money('IDR')
                    ->sortable()
                    ->visibleFrom('lg'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
