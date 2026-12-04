<?php

namespace App\Filament\Resources\AttendanceLogs\Schemas;

use App\Models\AttendanceLog;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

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
                    ->nullable(),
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
