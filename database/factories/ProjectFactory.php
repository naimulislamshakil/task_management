<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'name' => sprintf('%s %s', ucfirst(fake()->unique()->words(2, true)), fake()->unique()->numberBetween(100, 999999)),
            'order_version' => 0,
        ];
    }
}
