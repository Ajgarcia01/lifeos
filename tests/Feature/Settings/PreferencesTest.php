<?php

use App\Enums\DateFormat;
use App\Enums\Locale;
use App\Enums\UnitSystem;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function validPreferences(array $overrides = []): array
{
    return array_merge([
        'timezone' => 'Europe/Madrid',
        'locale' => 'es',
        'date_format' => 'Y-m-d',
        'week_starts_on' => 0,
        'units' => 'imperial',
        'daily_summary_enabled' => false,
        'daily_summary_time' => null,
        'document_reminders_enabled' => true,
        'birthday_reminders_enabled' => false,
        'trip_reminders_enabled' => true,
    ], $overrides);
}

test('guests cannot see preferences', function () {
    $this->get(route('preferences.edit'))->assertRedirect(route('login'));
});

test('preferences page is displayed with current values', function () {
    $user = User::factory()->create(['timezone' => 'America/New_York']);

    $this->actingAs($user)
        ->get(route('preferences.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Preferences')
            ->where('preferences.timezone', 'America/New_York')
            ->where('preferences.week_starts_on', 1)
            ->has('options.timezones'),
        );
});

test('preferences can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('preferences.update'), validPreferences())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('preferences.edit'));

    $user->refresh();

    expect($user->timezone)->toBe('Europe/Madrid')
        ->and($user->locale)->toBe(Locale::Spanish)
        ->and($user->date_format)->toBe(DateFormat::Iso)
        ->and($user->week_starts_on)->toBe(0)
        ->and($user->units)->toBe(UnitSystem::Imperial)
        ->and($user->birthday_reminders_enabled)->toBeFalse();
});

test('invalid preferences are rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('preferences.update'), validPreferences([
            'timezone' => 'Mars/Olympus',
            'locale' => 'fr',
            'date_format' => 'Y/d/m',
            'week_starts_on' => 3,
            'units' => 'parsecs',
        ]))
        ->assertSessionHasErrors(['timezone', 'locale', 'date_format', 'week_starts_on', 'units']);
});

test('daily summary time is required when the summary is enabled', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('preferences.update'), validPreferences(['daily_summary_enabled' => true]))
        ->assertSessionHasErrors('daily_summary_time');

    $this->actingAs($user)
        ->patch(route('preferences.update'), validPreferences([
            'daily_summary_enabled' => true,
            'daily_summary_time' => '08:30',
        ]))
        ->assertSessionHasNoErrors();

    expect(substr($user->refresh()->daily_summary_time, 0, 5))->toBe('08:30');
});

test('the user language is applied to the interface', function () {
    $user = User::factory()->create(['locale' => 'es']);

    $this->actingAs($user)
        ->get(route('today'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'es')
            ->where('translations.Today', 'Hoy')
            ->where('auth.preferences.locale', 'es'),
        );
});

test('shared user props never include secrets', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)
        ->get(route('today'))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('auth.user.password')
            ->missing('auth.user.two_factor_secret')
            ->missing('auth.user.two_factor_recovery_codes')
            ->missing('auth.user.remember_token')
            ->where('auth.user.two_factor_enabled', true),
        );
});

test('week boundaries follow the user preference and timezone', function () {
    $this->travelTo(now()->parse('2026-10-08 23:30:00', 'UTC')); // Thursday in UTC

    $user = User::factory()->create(['timezone' => 'Pacific/Auckland', 'week_starts_on' => 1]);

    // In Auckland it is already Friday 9 October.
    expect($user->localToday()->toDateString())->toBe('2026-10-09')
        ->and($user->localStartOfWeek()->toDateString())->toBe('2026-10-05');

    $user->week_starts_on = 0;

    expect($user->localStartOfWeek()->toDateString())->toBe('2026-10-04');
});
