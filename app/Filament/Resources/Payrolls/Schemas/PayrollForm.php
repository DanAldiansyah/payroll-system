<?php

namespace App\Filament\Resources\Payrolls\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PayrollForm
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
                Select::make('month')
                    ->label('Bulan')
                    ->options([
                        1 => 'Januari',
                        2 => 'Februari',
                        3 => 'Maret',
                        4 => 'April',
                        5 => 'Mei',
                        6 => 'Juni',
                        7 => 'Juli',
                        8 => 'Agustus',
                        9 => 'September',
                        10 => 'Oktober',
                        11 => 'November',
                        12 => 'Desember',
                    ])
                    ->required(),
                TextInput::make('year')
                    ->label('Tahun')
                    ->numeric()
                    ->minValue(2020)
                    ->maxValue(2100)
                    ->default((int) now()->format('Y'))
                    ->required(),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'locked' => 'Locked',
                    ])
                    ->default('draft')
                    ->required(),
                TextInput::make('work_days')
                    ->label('Hari Kerja')
                    ->numeric()
                    ->default(0)
                    ->required(),
                TextInput::make('late_days')
                    ->label('Terlambat')
                    ->numeric()
                    ->default(0)
                    ->required(),
                TextInput::make('overtime_days')
                    ->label('Lembur')
                    ->numeric()
                    ->default(0)
                    ->required(),
                TextInput::make('leave_days')
                    ->label('Cuti')
                    ->numeric()
                    ->default(0)
                    ->required(),
                TextInput::make('absent_days')
                    ->label('Alpa')
                    ->numeric()
                    ->default(0)
                    ->required(),
                TextInput::make('daily_rate')
                    ->label('Daily Rate')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->required(),
                TextInput::make('basic_salary')
                    ->label('Gaji Pokok')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->required(),
                TextInput::make('fixed_allowance')
                    ->label('Tunjangan Tetap')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->required(),
                TextInput::make('overtime_pay')
                    ->label('Upah Lembur')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->required(),
                TextInput::make('late_deduction')
                    ->label('Potongan Terlambat')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->required(),
                TextInput::make('absent_deduction')
                    ->label('Potongan Alpa')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->required(),
                TextInput::make('net_salary')
                    ->label('Gaji Bersih')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->required(),
            ]);
    }
}
