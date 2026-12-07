<?php

namespace App\Models;

use App\Services\PayrollCalculatorService;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nip',
    'name',
    'division',
    'basic_salary',
    'fixed_allowance',
    'fingerprint_id',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::updated(function (self $employee): void {
            if (! $employee->wasChanged(['basic_salary', 'fixed_allowance'])) {
                return;
            }

            app(PayrollCalculatorService::class)->syncDraftsForSalaryChange($employee);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2',
            'fixed_allowance' => 'decimal:2',
        ];
    }

    /**
     * @return Attribute<float, never>
     */
    protected function dailyRate(): Attribute
    {
        return Attribute::make(
            get: fn (): float => round((float) $this->basic_salary / 28, 2),
        );
    }

    /**
     * @return HasMany<AttendanceLog, $this>
     */
    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class);
    }

    /**
     * @return HasMany<Payroll, $this>
     */
    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }
}
