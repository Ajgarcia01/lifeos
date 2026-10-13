<?php

namespace Database\Factories;

use App\Enums\HabitFrequency;
use App\Models\Habit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Habit>
 */
class HabitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->randomElement(['Drink water', 'Read 20 minutes', 'Stretch', 'No alcohol', 'Sleep 7h']),
            'description' => null,
            'frequency' => HabitFrequency::Daily,
            'target_per_week' => null,
            'active' => true,
        ];
    }

    public function weekly(int $target): static
    {
        return $this->state(fn () => [
            'frequency' => HabitFrequency::Weekly,
            'target_per_week' => $target,
        ]);
    }
}
