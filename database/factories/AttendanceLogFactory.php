<?php

namespace Database\Factories;

use App\Models\AttendanceLog;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceLog>
 */
class AttendanceLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'scanned_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'status' => fake()->randomElement(['on_time', 'late', 'cuti', 'alpa']),
            'check_out_at' => function (array $attributes): ?CarbonImmutable {
                if (! in_array($attributes['status'] ?? null, ['on_time', 'late'], true)) {
                    return null;
                }

                $scannedAt = CarbonImmutable::parse($attributes['scanned_at']);
                $defaultCheckOut = $scannedAt->setTime(17, 0, 0);

                return $defaultCheckOut->greaterThan($scannedAt)
                    ? $defaultCheckOut
                    : $scannedAt->addMinutes(30);
            },
            'remarks' => fake()->optional()->sentence(),
        ];
    }
}
