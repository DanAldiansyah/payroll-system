<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $employees = [
            [
                'nip' => 'ST-0001',
                'name' => 'Budi Santoso',
                'division' => 'Produksi',
                'basic_salary' => 3500000,
                'fixed_allowance' => 500000,
                'fingerprint_id' => 'FP001',
            ],
            [
                'nip' => 'ST-0002',
                'name' => 'Siti Aminah',
                'division' => 'Keuangan',
                'basic_salary' => 5600000,
                'fixed_allowance' => 1000000,
                'fingerprint_id' => 'FP002',
            ],
            [
                'nip' => 'ST-0003',
                'name' => 'Agus Pratama',
                'division' => 'Gudang',
                'basic_salary' => 2800000,
                'fixed_allowance' => 350000,
                'fingerprint_id' => 'FP003',
            ],
            [
                'nip' => 'ST-0004',
                'name' => 'Dewi Lestari',
                'division' => 'HRD',
                'basic_salary' => 4900000,
                'fixed_allowance' => 850000,
                'fingerprint_id' => 'FP004',
            ],
            [
                'nip' => 'ST-0005',
                'name' => 'Hendra Wijaya',
                'division' => 'Distribusi',
                'basic_salary' => 4200000,
                'fixed_allowance' => 600000,
                'fingerprint_id' => 'FP005',
            ],
        ];

        foreach ($employees as $employee) {
            Employee::factory()->create($employee);
        }
    }
}
