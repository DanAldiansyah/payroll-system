<?php

namespace App\Filament\Resources\AttendanceLogs\Pages;

use App\Filament\Resources\AttendanceLogs\AttendanceLogResource;
use App\Http\Controllers\Api\AttendanceApiController;
use App\Http\Requests\StoreAttendanceRequest;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListAttendanceLogs extends ListRecords
{
    protected static string $resource = AttendanceLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('simulateFingerprintTap')
                ->label('Simulasi Tap Fingerprint')
                ->icon(Heroicon::OutlinedFingerPrint)
                ->color('info')
                ->modalHeading('Simulasi Tap Fingerprint')
                ->modalSubmitActionLabel('Tap Sekarang')
                ->schema([
                    Select::make('employee_id')
                        ->label('Karyawan')
                        ->options(fn (): array => Employee::query()
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (Employee $employee): array => [
                                $employee->id => "{$employee->name} ({$employee->fingerprint_id})",
                            ])
                            ->all())
                        ->searchable()
                        ->required(),
                    DateTimePicker::make('scanned_at')
                        ->label('Jam Scan (WIB)')
                        ->seconds(true)
                        ->default(fn (): string => now('Asia/Jakarta')->format('Y-m-d H:i:s'))
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $employee = Employee::findOrFail($data['employee_id']);

                    $request = StoreAttendanceRequest::create('/api/v1/attendance/push', 'POST', [
                        'fingerprint_id' => $employee->fingerprint_id,
                        'timestamp' => CarbonImmutable::parse($data['scanned_at'])->format('Y-m-d H:i:s'),
                    ]);
                    $request->setContainer(app())->setRedirector(app('redirect'));
                    $request->validateResolved();

                    $response = app(AttendanceApiController::class)->push($request);
                    $payload = $response->getData(true);

                    if ($response->getStatusCode() !== 200) {
                        Notification::make()
                            ->title('Simulasi gagal')
                            ->body($payload['message'] ?? 'Gagal mencatat presensi.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $type = $payload['data']['type'] ?? 'check_in';
                    $status = $payload['data']['attendance_log']['status'] ?? '-';

                    if ($type === 'early_check_out') {
                        Notification::make()
                            ->title('Pulang sebelum jam pulang (Alpa)')
                            ->body("{$employee->name} tap pulang pukul {$payload['data']['attendance_log']['check_out_at']} (< 16:30 WIB). Status diubah menjadi alpa.")
                            ->warning()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title($type === 'check_out' ? 'Tap pulang tercatat' : 'Tap masuk tercatat')
                        ->body(
                            $type === 'check_out'
                                ? "{$employee->name} tercatat pulang pukul {$payload['data']['attendance_log']['check_out_at']}."
                                : "{$employee->name} tercatat masuk dengan status: {$status}."
                        )
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
