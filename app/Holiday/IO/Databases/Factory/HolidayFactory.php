<?php

namespace App\Holiday\IO\Databases\Factory;

use App\Holiday\Entities\Models\Holiday;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Holiday>
 */
class HolidayFactory extends Factory
{
    protected $model = Holiday::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->word(),
            'date' => $this->faker->date(),
            'type' => $this->faker->randomElement(['public', 'special']),

        ];
    }
}
