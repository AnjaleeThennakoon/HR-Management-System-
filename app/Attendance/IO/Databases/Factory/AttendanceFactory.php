<?php

namespace App\Attendance\IO\Databases\Factory;

use App\Attendance\Entities\Models\Attendance;
use App\Employee\Entities\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

class AttendanceFactory extends Factory
{
    protected $model = Attendance::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'date' => $this->faker->date(),
            'in_time' => $this->faker->time(),
            'out_time' => $this->faker->time(),
            'late_minutes' => 0,
            'ot_minutes' => 0,
        ];
    }
}
