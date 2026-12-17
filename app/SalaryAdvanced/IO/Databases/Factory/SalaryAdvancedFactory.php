<?php

namespace App\SalaryAdvanced\IO\Databases\Factory;

use App\Employee\Entities\Models\Employee;
use App\SalaryAdvanced\Entities\Models\SalaryAdvanced;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalaryAdvanced>
 */
class SalaryAdvancedFactory extends Factory
{
    protected $model = SalaryAdvanced::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'month' => now()->month,
            'year' => now()->year,
            'amount' => 10000,
            'reason' => $this->faker->sentence(),
            'rejectReason' => null,
            'status' => 'Pending',
            'approved_user' => null,
            'approved_at' => null,
        ];
    }
}
