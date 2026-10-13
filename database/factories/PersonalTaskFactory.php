<?php

namespace Database\Factories;

use App\Enums\TaskCategory;
use App\Enums\TaskPriority;
use App\Models\PersonalTask;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PersonalTask>
 */
class PersonalTaskFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->randomElement(['Call grandma', 'Buy birthday present', 'Book dentist', 'Renew gym membership', 'Water the plants', 'Pay the parking fine']),
            'description' => null,
            'due_date' => null,
            'due_time' => null,
            'priority' => TaskPriority::Normal,
            'category' => fake()->randomElement(TaskCategory::cases()),
        ];
    }

    public function due(string $date, ?string $time = null): static
    {
        return $this->state(fn () => ['due_date' => $date, 'due_time' => $time]);
    }

    public function completed(): static
    {
        return $this->state(fn () => ['completed_at' => now()]);
    }
}
