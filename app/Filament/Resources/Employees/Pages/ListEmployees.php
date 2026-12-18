<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Services\EmployeeCsvImporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListEmployees extends ListRecords
{
    protected static string $resource = EmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadCsvTemplate')
                ->label('Template CSV')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('gray')
                ->action(function (EmployeeCsvImporter $importer): StreamedResponse {
                    $csv = $importer->templateCsv();

                    return response()->streamDownload(
                        function () use ($csv): void {
                            echo $csv;
                        },
                        'template-karyawan.csv',
                        ['Content-Type' => 'text/csv; charset=UTF-8'],
                    );
                }),
            Action::make('importCsv')
                ->label('Impor CSV')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->modalHeading('Impor Batch Karyawan (CSV)')
                ->modalDescription('Unggah file CSV dengan header: nip, name, division, basic_salary, fixed_allowance, fingerprint_id.')
                ->modalSubmitActionLabel('Impor Karyawan')
                ->schema([
                    FileUpload::make('csv_file')
                        ->label('File CSV Karyawan')
                        ->disk('local')
                        ->directory('imports/employees')
                        ->visibility('private')
                        ->acceptedFileTypes([
                            'text/csv',
                            'text/plain',
                            'application/csv',
                            'application/vnd.ms-excel',
                        ])
                        ->maxSize(2048)
                        ->helperText('Mendukung pemisah koma (,) maupun titik koma (;) dari Excel. Maksimal 2 MB.')
                        ->required(),
                ])
                ->action(function (array $data, EmployeeCsvImporter $importer): void {
                    $relativePath = (string) ($data['csv_file'] ?? '');
                    $disk = Storage::disk('local');
                    $absolutePath = $disk->path($relativePath);

                    try {
                        $result = $importer->importFromPath($absolutePath);
                    } finally {
                        if ($relativePath !== '' && $disk->exists($relativePath)) {
                            $disk->delete($relativePath);
                        }
                    }

                    if ($result['errors'] !== []) {
                        $preview = array_slice($result['errors'], 0, 5);
                        $remaining = count($result['errors']) - count($preview);
                        $body = implode("\n", $preview);

                        if ($remaining > 0) {
                            $body .= "\n(+{$remaining} error lainnya)";
                        }

                        Notification::make()
                            ->title('Impor CSV dibatalkan')
                            ->body($body)
                            ->danger()
                            ->persistent()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Impor karyawan berhasil')
                        ->body("{$result['imported']} karyawan berhasil ditambahkan.")
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
