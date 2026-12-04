<?php

namespace Database\Factories;

use App\Models\AttendanceLog;
use App\Models\Employee;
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
            'remarks' => fake()->optional()->sentence(),
        ];
    }
}
