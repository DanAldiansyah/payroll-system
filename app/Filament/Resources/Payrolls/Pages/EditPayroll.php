<?php

namespace App\Filament\Resources\Payrolls\Pages;

use App\Filament\Resources\Payrolls\PayrollResource;
use App\Services\PayrollCalculatorService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPayroll extends EditRecord
{
    protected static string $resource = PayrollResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return [
            ...$data,
            ...app(PayrollCalculatorService::class)->calculateBreakdown(
                basicSalary: (float) ($data['basic_salary'] ?? 0),
                fixedAllowance: (float) ($data['fixed_allowance'] ?? 0),
                workDays: (int) ($data['work_days'] ?? 0),
                lateDays: (int) ($data['late_days'] ?? 0),
                leaveDays: (int) ($data['leave_days'] ?? 0),
            ),
        ];
    }
}
