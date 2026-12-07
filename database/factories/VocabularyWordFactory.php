<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\VocabularyWord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VocabularyWord>
 */
class VocabularyWordFactory extends Factory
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
            'unit_id' => null,
            'term' => fake()->unique()->word(),
            'definition' => fake()->sentence(),
        ];
    }
}
