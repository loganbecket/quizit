<?php

namespace Database\Factories;

use App\Models\StudySet;
use App\Models\TestAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TestAttempt>
 */
class TestAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $questionCount = fake()->numberBetween(5, 20);

        return [
            'testable_type' => 'study_set',
            'testable_id' => StudySet::factory(),
            'user_id' => User::factory(),
            'correct_count' => fake()->numberBetween(0, $questionCount),
            'question_count' => $questionCount,
        ];
    }
}
