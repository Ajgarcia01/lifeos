<?php

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Models\PersonalDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PersonalDocument>
 */
class PersonalDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Passport',
            'type' => DocumentType::Passport,
            'identifier' => strtoupper(fake()->bothify('???######')),
            'issued_on' => null,
            'expires_on' => null,
            'reminder_days_before' => null,
            'notes' => null,
        ];
    }

    public function expiring(string $date, ?int $reminderDays = null): static
    {
        return $this->state(fn () => [
            'expires_on' => $date,
            'reminder_days_before' => $reminderDays,
        ]);
    }
}
