<?php

use App\Models\Person;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(now()->parse('2026-10-09 08:00:00', 'UTC'));
    $this->user = User::factory()->create(['timezone' => 'Europe/Madrid']);
});

test('a person can be added with only a name', function () {
    $this->actingAs($this->user)
        ->post(route('people.store'), ['name' => 'Ana'])
        ->assertRedirect(route('people.show', Person::sole()));

    expect(Person::sole()->user_id)->toBe($this->user->id);
});

test('birthdays may omit the year and accept 29 February', function () {
    $this->actingAs($this->user)
        ->post(route('people.store'), ['name' => 'Leap', 'birthday_month' => 2, 'birthday_day' => 29])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->user)
        ->post(route('people.store'), ['name' => 'Bad', 'birthday_month' => 2, 'birthday_day' => 30])
        ->assertSessionHasErrors('birthday_day');

    $this->actingAs($this->user)
        ->post(route('people.store'), ['name' => 'Bad', 'birthday_month' => 2, 'birthday_day' => 29, 'birth_year' => 2023])
        ->assertSessionHasErrors('birthday_day');

    $this->actingAs($this->user)
        ->post(route('people.store'), ['name' => 'Half', 'birthday_month' => 5])
        ->assertSessionHasErrors('birthday_day');

    $this->actingAs($this->user)
        ->post(route('people.store'), ['name' => 'Year only', 'birth_year' => 1990])
        ->assertSessionHasErrors('birth_year');
});

test('the next birthday handles the year boundary and leap days', function () {
    $today = now()->parse('2026-10-09', 'Europe/Madrid')->toImmutable();

    $leap = Person::factory()->birthday(2, 29, 1992)->make();
    expect($leap->nextBirthday($today)->toDateString())->toBe('2027-02-28')
        ->and($leap->turningAge($today))->toBe(35);

    $passed = Person::factory()->birthday(3, 1)->make();
    expect($passed->nextBirthday($today)->toDateString())->toBe('2027-03-01')
        ->and($passed->turningAge($today))->toBeNull();

    $todayBirthday = Person::factory()->birthday(10, 9, 2000)->make();
    expect($todayBirthday->nextBirthday($today)->toDateString())->toBe('2026-10-09')
        ->and($todayBirthday->turningAge($today))->toBe(26);
});

test('people of other users are not reachable', function () {
    $person = Person::factory()->create();

    $this->actingAs($this->user)->get(route('people.show', $person))->assertNotFound();
    $this->actingAs($this->user)->put(route('people.update', $person), ['name' => 'X'])->assertNotFound();
    $this->actingAs($this->user)->delete(route('people.destroy', $person))->assertNotFound();

    $this->actingAs($this->user)
        ->get(route('people.index'))
        ->assertInertia(fn (Assert $page) => $page->component('life/Index')->has('people', 0));
});

test('today shows upcoming birthdays', function () {
    Person::factory()->for($this->user)->birthday(10, 9)->create(['name' => 'Ana']);
    Person::factory()->for($this->user)->birthday(10, 12, 1990)->create(['name' => 'Luis']);
    Person::factory()->for($this->user)->birthday(10, 13)->create(['name' => 'Eva']);
    Person::factory()->for($this->user)->birthday(12, 25)->create(['name' => 'Far']);
    Person::factory()->birthday(10, 9)->create(['name' => 'Stranger']);

    $this->actingAs($this->user)
        ->get(route('today'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('today.alerts', 3)
            ->where('today.alerts.0.title', 'It’s Ana’s birthday today')
            ->where('today.alerts.1.title', 'Luis turns 36 in 3 days')
            ->where('today.alerts.2.title', 'Eva’s birthday in 4 days'),
        );

    $this->user->update(['birthday_reminders_enabled' => false]);

    $this->actingAs($this->user)
        ->get(route('today'))
        ->assertInertia(fn (Assert $page) => $page->has('today.alerts', 0));
});
