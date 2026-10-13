<?php

namespace Database\Factories;

use App\Enums\HealthGoalStatus;
use App\Enums\HealthGoalType;
use App\Models\HealthGoal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HealthGoal>
 */
class HealthGoalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->randomElement(['Run a half marathon', 'Bench press 80 kg', 'Sleep 7h a night', 'Walk 10k steps']),
            'description' => null,
            'type' => fake()->randomElement(HealthGoalType::cases()),
            'target_value' => null,
            'current_value' => null,
            'unit' => null,
            'target_date' => null,
            'status' => HealthGoalStatus::Active,
        ];
    }
}
