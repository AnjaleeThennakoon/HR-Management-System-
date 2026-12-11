<?php

namespace App\Attendance\IO\Databases\Factory;

use App\Attendance\Entities\Models\MonthlyAttendanceFinalized;
use App\Employee\Entities\Models\Employee;
use App\User\Entities\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MonthlyAttendanceFinalizedFactory extends Factory
{
    protected $model = MonthlyAttendanceFinalized::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'month' => $this->faker->numberBetween(1, 12),
            'year' => $this->faker->numberBetween(2020, 2026),
            'total_late_minutes' => $this->faker->numberBetween(0, 120),
            'total_ot_minutes' => $this->faker->numberBetween(0, 300),
            'total_no_pay_days' => $this->faker->numberBetween(0, 5),
            'finalized_by' => User::factory(),
            'finalized_at' => now(),

        ];
    }
}
