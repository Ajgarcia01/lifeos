<?php

namespace Database\Factories;

use App\Enums\EventCategory;
use App\Models\PersonalEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PersonalEvent>
 */
class PersonalEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->addDays(fake()->numberBetween(0, 20))->setTime(fake()->numberBetween(8, 20), 0);

        return [
            'user_id' => User::factory(),
            'title' => fake()->randomElement(['Dinner with friends', 'Dentist', 'Yoga class', 'Family lunch', 'Cinema', 'Haircut']),
            'description' => null,
            'starts_at' => $start,
            'ends_at' => $start->addHour(),
            'all_day' => false,
            'location' => fake()->optional()->city(),
            'category' => fake()->randomElement(EventCategory::cases()),
        ];
    }

    /**
     * A timed event at a UTC instant.
     */
    public function at(string $startsAtUtc, ?string $endsAtUtc = null): static
    {
        return $this->state(fn () => [
            'starts_at' => $startsAtUtc,
            'ends_at' => $endsAtUtc,
            'all_day' => false,
        ]);
    }

    /**
     * An all-day event spanning floating dates (inclusive).
     */
    public function allDay(string $from, ?string $to = null): static
    {
        return $this->state(fn () => [
            'starts_at' => $from.' 00:00:00',
            'ends_at' => ($to ?? $from).' 00:00:00',
            'all_day' => true,
        ]);
    }
}
