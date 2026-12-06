<?php

namespace Database\Factories;

use App\Models\Card;
use App\Models\StudySet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Card>
 */
class CardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'study_set_id' => StudySet::factory(),
            'term' => fake()->unique()->word(),
            'definition' => fake()->sentence(),
            'position' => fake()->numberBetween(1, 100),
        ];
    }
}
