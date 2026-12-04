<?php

namespace App\Filament\Resources\AttendanceLogs\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class AttendanceLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employee_id')
                    ->label('Karyawan')
                    ->relationship('employee', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                DateTimePicker::make('scanned_at')
                    ->label('Scanned At')
                    ->seconds(true)
                    ->required(),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'on_time' => 'On Time',
                        'late' => 'Late',
                        'cuti' => 'Cuti',
                        'alpa' => 'Alpa',
                    ])
                    ->required(),
                Textarea::make('remarks')
                    ->label('Keterangan')
                    ->columnSpanFull(),
            ]);
    }
}
