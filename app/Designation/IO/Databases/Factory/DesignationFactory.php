<?php

namespace App\Designation\IO\Databases\Factory;

use App\Designation\Entities\Models\Designation;
use Illuminate\Database\Eloquent\Factories\Factory;

class DesignationFactory extends Factory
{
    protected $model = Designation::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->name(),
            'level' => 1,
            'upper_level' => null,
        ];
    }
}
