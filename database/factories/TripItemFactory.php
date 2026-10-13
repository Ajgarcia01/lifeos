<?php

namespace Database\Factories;

use App\Enums\TripItemType;
use App\Models\Trip;
use App\Models\TripItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TripItem>
 */
class TripItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'type' => TripItemType::Hotel,
            'title' => 'Hotel '.fake()->lastName(),
            'starts_at' => null,
            'ends_at' => null,
            'location' => fake()->city(),
            'booking_reference' => strtoupper(fake()->bothify('??####')),
            'url' => null,
            'notes' => null,
            'metadata' => ['has_start_time' => false, 'has_end_time' => false],
        ];
    }
}
