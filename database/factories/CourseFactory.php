<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'دورة '.fake()->words(2, true),
            'slug' => Str::slug(fake()->unique()->words(3, true)).'-'.Str::lower(Str::random(4)),
            'description' => fake()->sentence(),
            'is_published' => true,
        ];
    }
}
