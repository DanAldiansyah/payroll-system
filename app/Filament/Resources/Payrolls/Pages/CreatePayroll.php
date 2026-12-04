<?php

namespace App\Filament\Resources\Payrolls\Pages;

use App\Filament\Resources\Payrolls\PayrollResource;
use App\Services\PayrollCalculatorService;
use Filament\Resources\Pages\CreateRecord;

class CreatePayroll extends CreateRecord
{
    protected static string $resource = PayrollResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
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
