<?php

namespace Database\Factories;

use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => \App\Models\User::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'status' => fake()->randomElement(['pending','in_progress','completed']),
            'priority' => fake()->randomElement([ 'low','medium','high',]),
            'due_date' => fake()->optional()->dateTimeBetween('-1 month','+1 month'),
        ];
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'due_date' => now()->subDays(5),
        ]);
    }

    public function completed(): static
    {
         return $this->state(fn (array $attributes) => [
            'status' => 'completed',
         ]);
    }
}