<?php

namespace Database\Factories;

use App\Models\Level;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Module>
 */
class ModuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'level_id' => Level::factory(),
            'title' => 'وحدة '.fake()->word(),
        ];
    }
}
