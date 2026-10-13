<?php

namespace Database\Factories;

use App\Models\GoogleAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoogleAccount>
 */
class GoogleAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'google_id' => (string) fake()->randomNumber(9, true),
            'email' => fake()->safeEmail(),
            'access_token' => 'test-access-token',
            'refresh_token' => 'test-refresh-token',
            'token_expires_at' => now()->addHour(),
            'scopes' => ['openid', 'email', 'https://www.googleapis.com/auth/calendar.readonly'],
        ];
    }

    public function expiredToken(): static
    {
        return $this->state(fn () => ['token_expires_at' => now()->subMinute()]);
    }
}
