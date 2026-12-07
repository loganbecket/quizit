<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'name' => 'Unit '.fake()->numberBetween(1, 20),
            'position' => fake()->numberBetween(1, 20),
        ];
    }
}
