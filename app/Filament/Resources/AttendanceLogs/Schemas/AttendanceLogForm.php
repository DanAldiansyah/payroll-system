<?php

namespace App\Filament\Resources\AttendanceLogs\Schemas;

use App\Models\AttendanceLog;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class AttendanceLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Catatan Presensi Harian')
                    ->description('Standar jam masuk <= 08:15 WIB dan jam pulang minimal >= 16:30 WIB.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('employee_id')
                            ->label('Karyawan')
                            ->relationship('employee', 'name')
                            ->searchable()
                            ->preload()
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
                        DateTimePicker::make('scanned_at')
                            ->label('Jam Masuk (WIB)')
                            ->seconds(true)
                            ->rule(fn (Get $get, ?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                                $employeeId = $get('employee_id');

                                if (blank($employeeId) || blank($value)) {
                                    return;
                                }

                                $scannedDate = CarbonImmutable::parse((string) $value)->toDateString();

                                $exists = AttendanceLog::query()
                                    ->where('employee_id', $employeeId)
                                    ->where('scanned_date', $scannedDate)
                                    ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                                    ->exists();

                                if ($exists) {
                                    $fail('Karyawan sudah memiliki data presensi pada tanggal tersebut.');
                                }
                            })
                            ->required(),
                        DateTimePicker::make('check_out_at')
                            ->label('Jam Pulang (WIB)')
                            ->seconds(true)
                            ->after('scanned_at')
                            ->helperText('Jam pulang sebelum 16:30 WIB otomatis mengubah status menjadi Alpa.')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                if (blank($state)) {
                                    return;
                                }

                                $checkOutTime = CarbonImmutable::parse($state)->format('H:i:s');
                                $currentStatus = $get('status');

                                if (
                                    $checkOutTime < AttendanceLog::CHECK_OUT_EARLIEST_TIME
                                    && in_array($currentStatus, [null, '', 'on_time', 'late'], true)
                                ) {
                                    $set('status', 'alpa');

                                    if (blank($get('remarks'))) {
                                        $set('remarks', 'Pulang sebelum jam pulang (< 16:30 WIB)');
                                    }
                                }
                            })
                            ->nullable(),
                        Textarea::make('remarks')
                            ->label('Keterangan')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
