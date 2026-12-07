<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseTest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseTest>
 */
class CourseTestFactory extends Factory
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
            'name' => 'Final exam',
            'selection' => ['all' => true],
        ];
    }
}
