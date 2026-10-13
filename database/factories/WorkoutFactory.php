<?php

namespace Database\Factories;

use App\Enums\WorkoutType;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workout>
 */
class WorkoutFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'workout_date' => now()->subDays(fake()->numberBetween(0, 20))->toDateString(),
            'type' => WorkoutType::Running,
            'title' => 'Easy run',
            'distance_km' => fake()->randomFloat(2, 3, 15),
            'duration_seconds' => fake()->numberBetween(20, 90) * 60,
            'calories' => null,
            'rpe' => fake()->numberBetween(3, 8),
            'notes' => null,
        ];
    }

    public function strength(): static
    {
        return $this->state(fn () => [
            'type' => WorkoutType::Strength,
            'title' => 'Gym session',
            'distance_km' => null,
        ]);
    }

    public function on(string $date): static
    {
        return $this->state(fn () => ['workout_date' => $date]);
    }
}
