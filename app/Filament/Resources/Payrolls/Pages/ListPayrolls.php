<?php

namespace App\Filament\Resources\Payrolls\Pages;

use App\Filament\Resources\Payrolls\PayrollResource;
use App\Models\Employee;
use App\Models\Payroll;
use App\Services\PayrollCalculatorService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPayrolls extends ListRecords
{
    protected static string $resource = PayrollResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('bulkCalculatePayroll')
                ->label('Kalkulasi Gaji Massal')
                ->icon(Heroicon::OutlinedCalculator)
                ->color('primary')
                ->modalHeading('Kalkulasi Gaji Massal')
                ->modalSubmitActionLabel('Proses Kalkulasi')
                ->schema([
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
                        ->default((int) now()->format('n'))
                        ->required(),
                    TextInput::make('year')
                        ->label('Tahun')
                        ->numeric()
                        ->minValue(2020)
                        ->maxValue(2100)
                        ->default((int) now()->format('Y'))
                        ->required(),
                ])
                ->action(function (array $data, PayrollCalculatorService $calculator): void {
                    $month = (int) $data['month'];
                    $year = (int) $data['year'];
                    $processed = 0;
                    $skippedLocked = 0;

                    $existingByEmployee = Payroll::query()
                        ->where('month', $month)
                        ->where('year', $year)
                        ->get()
                        ->keyBy('employee_id');

                    foreach (Employee::query()->get() as $employee) {
                        $existing = $existingByEmployee->get($employee->id);

                        if ($existing && $existing->status === 'locked') {
                            $skippedLocked++;

                            continue;
                        }

                        $breakdown = $calculator->calculateForEmployee($employee, $month, $year);

                        Payroll::updateOrCreate(
                            [
                                'employee_id' => $employee->id,
                                'month' => $month,
                                'year' => $year,
                            ],
                            [
                                ...$breakdown,
                                'status' => 'draft',
                            ],
                        );

                        $processed++;
                    }

                    Notification::make()
                        ->title('Kalkulasi gaji massal selesai')
                        ->body("{$processed} karyawan diproses, {$skippedLocked} data terkunci dilewati.")
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
