<?php

namespace App\Filament\Resources\Payrolls\Pages;

use App\Filament\Resources\Payrolls\PayrollResource;
use App\Models\Employee;
use App\Models\Payroll;
use App\Services\PayrollCalculatorService;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
                    $calculator->markIncompleteLogsAsAbsent(CarbonImmutable::now('Asia/Jakarta')->subDay());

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
            Action::make('bulkLockPayroll')
                ->label('Lock Payroll Massal')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Kunci Semua Payroll Periode')
                ->modalDescription('Semua payroll berstatus draft pada bulan dan tahun terpilih akan dikunci permanen.')
                ->modalSubmitActionLabel('Kunci Sekarang')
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
                ->action(function (array $data): void {
                    $month = (int) $data['month'];
                    $year = (int) $data['year'];
                    $locked = 0;

                    $drafts = Payroll::query()
                        ->where('month', $month)
                        ->where('year', $year)
                        ->where('status', 'draft')
                        ->get();

                    foreach ($drafts as $payroll) {
                        $payroll->update(['status' => 'locked']);
                        $locked++;
                    }

                    Notification::make()
                        ->title('Lock payroll massal selesai')
                        ->body("{$locked} data payroll periode ".sprintf('%02d/%d', $month, $year).' berhasil dikunci.')
                        ->success()
                        ->send();
                }),
            Action::make('exportCsv')
                ->label('Ekspor CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->modalHeading('Ekspor Rekap Penggajian (CSV Transfer Bank)')
                ->modalSubmitActionLabel('Unduh CSV')
                ->schema([
                    Select::make('month')
                        ->label('Bulan (Opsional)')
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
                        ->placeholder('Semua Bulan'),
                    TextInput::make('year')
                        ->label('Tahun (Opsional)')
                        ->numeric()
                        ->minValue(2020)
                        ->maxValue(2100)
                        ->placeholder('Semua Tahun'),
                ])
                ->action(function (array $data): StreamedResponse {
                    $query = Payroll::query()
                        ->with('employee')
                        ->when(filled($data['month'] ?? null), fn ($q) => $q->where('month', (int) $data['month']))
                        ->when(filled($data['year'] ?? null), fn ($q) => $q->where('year', (int) $data['year']))
                        ->orderBy('year', 'desc')
                        ->orderBy('month', 'desc');

                    $payrolls = $query->get();
                    $filename = 'rekap-payroll-'.now()->format('Ymd-His').'.csv';

                    return response()->streamDownload(function () use ($payrolls): void {
                        $handle = fopen('php://output', 'w');

                        if ($handle === false) {
                            return;
                        }

                        fwrite($handle, "\xEF\xBB\xBF");
                        fputcsv($handle, ['Nama Karyawan', 'NIP', 'Total Gaji Bersih']);

                        foreach ($payrolls as $payroll) {
                            fputcsv($handle, [
                                $this->sanitizeCsvCell($payroll->employee->name),
                                $this->sanitizeCsvCell($payroll->employee->nip),
                                number_format((float) $payroll->net_salary, 2, '.', ''),
                            ]);
                        }

                        fclose($handle);
                    }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),
            CreateAction::make(),
        ];
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
