<?php

namespace App\Models;

use Database\Factories\PayrollFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id',
    'month',
    'year',
    'work_days',
    'late_days',
    'overtime_days',
    'leave_days',
    'absent_days',
    'daily_rate',
    'basic_salary',
    'fixed_allowance',
    'overtime_pay',
    'late_deduction',
    'absent_deduction',
    'net_salary',
    'status',
])]
class Payroll extends Model
{
    /** @use HasFactory<PayrollFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::updating(function (self $payroll): bool {
            return $payroll->getOriginal('status') !== 'locked';
        });

        static::deleting(function (self $payroll): bool {
            return $payroll->getOriginal('status') !== 'locked';
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'work_days' => 'integer',
            'late_days' => 'integer',
            'overtime_days' => 'integer',
            'leave_days' => 'integer',
            'absent_days' => 'integer',
            'daily_rate' => 'decimal:2',
            'basic_salary' => 'decimal:2',
            'fixed_allowance' => 'decimal:2',
            'overtime_pay' => 'decimal:2',
            'late_deduction' => 'decimal:2',
            'absent_deduction' => 'decimal:2',
            'net_salary' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
