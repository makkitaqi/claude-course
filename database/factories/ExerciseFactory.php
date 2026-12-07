<?php

namespace Database\Factories;

use App\Enums\ExerciseType;
use App\Models\Exercise;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exercise>
 */
class ExerciseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'module_id' => Module::factory(),
            'title' => 'تمرين '.fake()->word(),
            'instructions' => fake()->sentence(),
            'type' => ExerciseType::Text,
        ];
    }
}
