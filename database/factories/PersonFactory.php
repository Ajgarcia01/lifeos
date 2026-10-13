<?php

namespace Database\Factories;

use App\Models\Person;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Person>
 */
class PersonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->firstName().' '.fake()->lastName(),
            'relationship' => fake()->randomElement(['Friend', 'Sister', 'Brother', 'Mother', 'Father', 'Partner', 'Cousin', null]),
            'birthday_month' => null,
            'birthday_day' => null,
            'birth_year' => null,
            'phone' => null,
            'email' => null,
            'notes' => null,
            'last_seen_on' => null,
        ];
    }

    public function birthday(int $month, int $day, ?int $year = null): static
    {
        return $this->state(fn () => [
            'birthday_month' => $month,
            'birthday_day' => $day,
            'birth_year' => $year,
        ]);
    }
}
