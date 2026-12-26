<?php

namespace Database\Factories;

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subdomain' => fake()->unique()->bothify('workspace-####'),
            'subscription_id' => fake()->unique()->numberBetween(1000, 999999),
            'settings' => [],
        ];
    }
}
