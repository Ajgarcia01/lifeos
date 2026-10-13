<?php

use App\Models\PersonalEvent;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(now()->parse('2026-10-09 10:00:00', 'UTC'));
    $this->user = User::factory()->create(['timezone' => 'Europe/Madrid']);
});

function eventPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Dinner with Ana',
        'description' => null,
        'location' => 'Casa Lucio',
        'category' => 'social',
        'all_day' => false,
        'start_date' => '2026-10-10',
        'start_time' => '21:00',
        'end_date' => null,
        'end_time' => '23:00',
    ], $overrides);
}

test('guests cannot open the calendar', function () {
    $this->get(route('calendar'))->assertRedirect(route('login'));
});

test('a timed event is stored in UTC from the user local time', function () {
    $this->actingAs($this->user)
        ->post(route('events.store'), eventPayload())
        ->assertSessionHasNoErrors();

    $event = PersonalEvent::sole();

    expect($event->user_id)->toBe($this->user->id)
        ->and($event->starts_at->toDateTimeString())->toBe('2026-10-10 19:00:00')
        ->and($event->ends_at->toDateTimeString())->toBe('2026-10-10 21:00:00')
        ->and($event->source->value)->toBe('local');
});

test('an all-day event keeps floating dates', function () {
    $this->actingAs($this->user)
        ->post(route('events.store'), eventPayload([
            'all_day' => true,
            'start_time' => null,
            'end_time' => null,
            'start_date' => '2026-10-12',
            'end_date' => '2026-10-14',
        ]))
        ->assertSessionHasNoErrors();

    $event = PersonalEvent::sole();

    expect($event->all_day)->toBeTrue()
        ->and($event->starts_at->toDateTimeString())->toBe('2026-10-12 00:00:00')
        ->and($event->localEndDate('Pacific/Auckland'))->toBe('2026-10-14');
});

test('event validation errors are reported', function () {
    $this->actingAs($this->user)
        ->post(route('events.store'), eventPayload([
            'title' => '',
            'category' => 'work',
            'start_time' => null,
            'end_date' => '2026-10-01',
        ]))
        ->assertSessionHasErrors(['title', 'category', 'start_time', 'end_date']);

    expect(PersonalEvent::count())->toBe(0);
});

test('an event cannot end before it starts', function () {
    $this->actingAs($this->user)
        ->post(route('events.store'), eventPayload(['start_time' => '21:00', 'end_date' => '2026-10-10', 'end_time' => '20:00']))
        ->assertSessionHasErrors('end_time');
});

test('the calendar shows only the user events for the requested month', function () {
    PersonalEvent::factory()->for($this->user)->at('2026-10-15 09:00:00', '2026-10-15 10:00:00')->create(['title' => 'Mine']);
    PersonalEvent::factory()->for($this->user)->at('2026-12-15 09:00:00')->create(['title' => 'December']);
    PersonalEvent::factory()->at('2026-10-15 09:00:00')->create(['title' => 'Someone else']);

    $this->actingAs($this->user)
        ->get(route('calendar', ['month' => '2026-10']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('calendar/Index')
            ->where('month', '2026-10')
            ->has('events', 1)
            ->where('events.0.title', 'Mine')
            ->where('events.0.form.start_time', '11:00'),
        );
});

test('an invalid month falls back to the current month', function () {
    $this->actingAs($this->user)
        ->get(route('calendar', ['month' => 'nonsense']))
        ->assertInertia(fn (Assert $page) => $page->where('month', '2026-10'));
});

test('a user can update and delete their event', function () {
    $event = PersonalEvent::factory()->for($this->user)->create();

    $this->actingAs($this->user)
        ->put(route('events.update', $event), eventPayload(['title' => 'Renamed']))
        ->assertSessionHasNoErrors();

    expect($event->refresh()->title)->toBe('Renamed');

    $this->actingAs($this->user)->delete(route('events.destroy', $event));

    expect(PersonalEvent::count())->toBe(0);
});

test('users cannot touch events of other users', function () {
    $event = PersonalEvent::factory()->create();

    $this->actingAs($this->user)
        ->put(route('events.update', $event), eventPayload())
        ->assertNotFound();

    $this->actingAs($this->user)
        ->delete(route('events.destroy', $event))
        ->assertNotFound();

    expect($event->refresh()->exists)->toBeTrue();
});

test('google events are read-only', function () {
    $event = PersonalEvent::factory()->for($this->user)->create();
    $event->forceFill(['source' => 'google', 'external_id' => 'abc'])->save();

    $this->actingAs($this->user)
        ->put(route('events.update', $event), eventPayload())
        ->assertForbidden();

    $this->actingAs($this->user)
        ->delete(route('events.destroy', $event))
        ->assertForbidden();
});
