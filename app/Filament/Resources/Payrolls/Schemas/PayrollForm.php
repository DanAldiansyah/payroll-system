<?php

namespace App\Filament\Resources\Payrolls\Schemas;

use App\Models\Employee;
use App\Models\Payroll;
use App\Services\PayrollCalculatorService;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class PayrollForm
{
    public static function configure(Schema $schema): Schema
    {
        $daysInPeriod = function (Get $get): int {
            $month = (int) ($get('month') ?: now()->month);
            $year = (int) ($get('year') ?: now()->year);

            if ($month < 1 || $month > 12 || $year < 2020 || $year > 2100) {
                return 31;
            }

            return CarbonImmutable::create($year, $month, 1)->daysInMonth;
        };

        $recalculate = function (Get $get, Set $set) use ($daysInPeriod): void {
            $maxDays = $daysInPeriod($get);
            $workDays = min((int) ($get('work_days') ?? 0), $maxDays);

            $breakdown = app(PayrollCalculatorService::class)->calculateBreakdown(
                basicSalary: (float) ($get('basic_salary') ?? 0),
                fixedAllowance: (float) ($get('fixed_allowance') ?? 0),
                workDays: $workDays,
                lateDays: (int) ($get('late_days') ?? 0),
                leaveDays: (int) ($get('leave_days') ?? 0),
            );

            $set('overtime_days', $breakdown['overtime_days']);
            $set('absent_days', $breakdown['absent_days']);
            $set('daily_rate', $breakdown['daily_rate']);
            $set('overtime_pay', $breakdown['overtime_pay']);
            $set('late_deduction', $breakdown['late_deduction']);
            $set('absent_deduction', $breakdown['absent_deduction']);
            $set('net_salary', $breakdown['net_salary']);
        };

        $clampAndRecalculate = function (Get $get, Set $set) use ($daysInPeriod, $recalculate): void {
            $maxDays = $daysInPeriod($get);

            if ((int) ($get('work_days') ?? 0) > $maxDays) {
                $set('work_days', $maxDays);
            }

            $recalculate($get, $set);
        };

        return $schema
            ->components([
                Section::make('Periode & Karyawan')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('employee_id')
                            ->label('Karyawan')
                            ->relationship('employee', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function (?string $state, Get $get, Set $set) use ($recalculate): void {
                                if ($state !== null) {
                                    $employee = Employee::find($state);

                                    if ($employee !== null) {
                                        $set('basic_salary', (float) $employee->basic_salary);
                                        $set('fixed_allowance', (float) $employee->fixed_allowance);
                                    }
                                }

                                $recalculate($get, $set);
                            })
                            ->required(),
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'draft' => 'Draft',
                                'locked' => 'Locked',
                            ])
                            ->default('draft')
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
                            ->live()
                            ->afterStateUpdated($clampAndRecalculate)
                            ->rule(fn (Get $get, ?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                                $employeeId = $get('employee_id');
                                $year = $get('year');

                                if (blank($employeeId) || blank($value) || blank($year)) {
                                    return;
                                }

                                $exists = Payroll::query()
                                    ->where('employee_id', $employeeId)
                                    ->where('month', (int) $value)
                                    ->where('year', (int) $year)
                                    ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                                    ->exists();

                                if ($exists) {
                                    $fail('Payroll untuk karyawan pada periode bulan dan tahun ini sudah ada.');
                                }
                            })
                            ->required(),
                        TextInput::make('year')
                            ->label('Tahun')
                            ->numeric()
                            ->minValue(2020)
                            ->maxValue(2100)
                            ->default((int) now()->format('Y'))
                            ->live(onBlur: true)
                            ->afterStateUpdated($clampAndRecalculate)
                            ->required(),
                    ]),
                Section::make('Rekap Kehadiran')
                    ->description('Lembur dan Alpa dihitung otomatis berdasarkan standar 28 hari kerja.')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('work_days')
                            ->label('Hari Kerja')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(fn (Get $get): int => $daysInPeriod($get))
                            ->helperText(fn (Get $get): string => "Maksimal {$daysInPeriod($get)} hari untuk periode ini.")
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated($recalculate)
                            ->required(),
                        TextInput::make('late_days')
                            ->label('Terlambat')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(fn (Get $get): int => max(0, (int) ($get('work_days') ?? 0)))
                            ->helperText(fn (Get $get): string => 'Maksimal '.max(0, (int) ($get('work_days') ?? 0)).' hari sesuai hari kerja.')
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated($recalculate)
                            ->required(),
                        TextInput::make('leave_days')
                            ->label('Cuti')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(fn (Get $get): int => max(0, $daysInPeriod($get) - max(0, (int) ($get('work_days') ?? 0))))
                            ->helperText(fn (Get $get): string => 'Maksimal '.max(0, $daysInPeriod($get) - max(0, (int) ($get('work_days') ?? 0))).' hari (Hari Kerja + Cuti <= '.$daysInPeriod($get).').')
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated($recalculate)
                            ->required(),
                        TextInput::make('overtime_days')
                            ->label('Lembur')
                            ->numeric()
                            ->default(0)
                            ->readOnly()
                            ->required(),
                        TextInput::make('absent_days')
                            ->label('Alpa')
                            ->numeric()
                            ->default(0)
                            ->readOnly()
                            ->required(),
                    ]),
                Section::make('Rincian Gaji & Potongan')
                    ->description('Total gaji bersih dihitung otomatis dari penerimaan dikurangi potongan.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('basic_salary')
                            ->label('Gaji Pokok')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated($recalculate)
                            ->required(),
                        TextInput::make('fixed_allowance')
                            ->label('Tunjangan Tetap')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated($recalculate)
                            ->required(),
                        TextInput::make('daily_rate')
                            ->label('Daily Rate')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->readOnly()
                            ->required(),
                        TextInput::make('overtime_pay')
                            ->label('Upah Lembur')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->readOnly()
                            ->required(),
                        TextInput::make('late_deduction')
                            ->label('Potongan Terlambat')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->readOnly()
                            ->required(),
                        TextInput::make('absent_deduction')
                            ->label('Potongan Alpa')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->readOnly()
                            ->required(),
                        TextInput::make('net_salary')
                            ->label('Gaji Bersih (Take Home Pay)')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->readOnly()
                            ->columnSpanFull()
                            ->required(),
                    ]),
            ]);
    }
}
