<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nip' => fake()->unique()->numerify('ST-####'),
            'name' => fake()->name(),
            'division' => fake()->randomElement(['Produksi', 'Gudang', 'Distribusi', 'Keuangan', 'HRD']),
            'basic_salary' => fake()->randomElement([2800000, 3500000, 4200000, 5600000, 7000000]),
            'fixed_allowance' => fake()->randomElement([300000, 500000, 750000, 1000000]),
            'fingerprint_id' => fake()->unique()->numerify('FP###'),
        ];
    }
}
