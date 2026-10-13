<?php

namespace Database\Factories;

use App\Enums\TripStatus;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trip>
 */
class TripFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->addDays(fake()->numberBetween(5, 60));

        return [
            'user_id' => User::factory(),
            'name' => fake()->randomElement(['Weekend in Lisbon', 'Summer in Menorca', 'Rome with friends', 'Ski trip']),
            'destination' => fake()->city(),
            'starts_on' => $start->toDateString(),
            'ends_on' => $start->addDays(fake()->numberBetween(1, 7))->toDateString(),
            'description' => null,
            'status' => TripStatus::Planned,
        ];
    }

    public function between(string $start, string $end): static
    {
        return $this->state(fn () => ['starts_on' => $start, 'ends_on' => $end]);
    }
}
