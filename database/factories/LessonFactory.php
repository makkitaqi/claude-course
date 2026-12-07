<?php

namespace Database\Factories;

use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'module_id' => Module::factory(),
            'title' => 'درس '.fake()->word(),
            'summary' => fake()->sentence(),
            'duration_seconds' => fake()->numberBetween(480, 900),
            'is_free_preview' => false,
        ];
    }
}
