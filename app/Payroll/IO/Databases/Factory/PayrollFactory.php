<?php

namespace App\Payroll\IO\Databases\Factory;

use App\Employee\Entities\Models\Employee;
use App\Payroll\Entities\Models\Payroll;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payroll>
 */
class PayrollFactory extends Factory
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
            'year' => $this->faker->year(),
            'month' => $this->faker->month(),
            'basic_salary' => $this->faker->numberBetween(30000, 100000),
            'allowances' => $this->faker->numberBetween(0, 5000),
            'deductions' => $this->faker->numberBetween(0, 3000),
            'net_salary' => $this->faker->numberBetween(25000, 95000),
            'EPF' => $this->faker->numberBetween(0, 12000),
        ];
    }
}
