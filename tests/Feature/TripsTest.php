<?php

use App\Models\PersonalTask;
use App\Models\Trip;
use App\Models\TripItem;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(now()->parse('2026-10-09 08:00:00', 'UTC'));
    $this->user = User::factory()->create(['timezone' => 'Europe/Madrid']);
});

function tripPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Lisbon weekend',
        'destination' => 'Lisbon',
        'starts_on' => '2026-10-16',
        'ends_on' => '2026-10-18',
        'description' => null,
        'status' => 'booked',
    ], $overrides);
}

function itemPayload(array $overrides = []): array
{
    return array_merge([
        'type' => 'flight',
        'title' => 'TP1027 MAD → LIS',
        'start_date' => '2026-10-16',
        'start_time' => '00:00',
        'end_date' => '2026-10-16',
        'end_time' => '01:15',
        'location' => 'Madrid Barajas T2',
        'booking_reference' => 'ABC123',
        'url' => 'https://example.com/booking',
        'notes' => null,
    ], $overrides);
}

test('a trip can be created and opened', function () {
    $response = $this->actingAs($this->user)->post(route('trips.store'), tripPayload());

    $trip = Trip::sole();
    $response->assertRedirect(route('trips.show', $trip));

    $this->actingAs($this->user)
        ->get(route('trips.show', $trip))
        ->assertInertia(fn (Assert $page) => $page
            ->component('trips/Show')
            ->where('trip.name', 'Lisbon weekend')
            ->where('trip.days', 3)
            ->where('trip.phase', 'upcoming'),
        );
});

test('trip dates must be coherent', function () {
    $this->actingAs($this->user)
        ->post(route('trips.store'), tripPayload(['ends_on' => '2026-10-10', 'status' => 'dreaming']))
        ->assertSessionHasErrors(['ends_on', 'status']);
});

test('trip items are stored with floating local times', function () {
    $trip = Trip::factory()->for($this->user)->create();

    $this->actingAs($this->user)
        ->post(route('trips.items.store', $trip), itemPayload())
        ->assertSessionHasNoErrors();

    $item = TripItem::sole();

    expect($item->starts_at->format('Y-m-d H:i'))->toBe('2026-10-16 00:00');

    $this->actingAs($this->user)
        ->get(route('trips.show', $trip))
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.0.start_time', '00:00')
            ->where('items.0.end_time', '01:15'),
        );
});

test('trip item validation', function () {
    $trip = Trip::factory()->for($this->user)->create();

    $this->actingAs($this->user)
        ->post(route('trips.items.store', $trip), itemPayload([
            'type' => 'spaceship',
            'url' => 'javascript:alert(1)',
            'end_date' => '2026-10-15',
        ]))
        ->assertSessionHasErrors(['type', 'url']);

    $this->actingAs($this->user)
        ->post(route('trips.items.store', $trip), itemPayload(['end_date' => '2026-10-15']))
        ->assertSessionHasErrors('end_date');
});

test('other users cannot see or change a trip or its items', function () {
    $trip = Trip::factory()->create();
    $item = TripItem::factory()->for($trip)->create();

    $this->actingAs($this->user)->get(route('trips.show', $trip))->assertNotFound();
    $this->actingAs($this->user)->put(route('trips.update', $trip), tripPayload())->assertNotFound();
    $this->actingAs($this->user)->delete(route('trips.destroy', $trip))->assertNotFound();
    $this->actingAs($this->user)->post(route('trips.items.store', $trip), itemPayload())->assertNotFound();
    $this->actingAs($this->user)->delete(route('trips.items.destroy', [$trip, $item]))->assertNotFound();

    expect(TripItem::count())->toBe(1);
});

test('an item cannot be reached through another trip', function () {
    $mine = Trip::factory()->for($this->user)->create();
    $foreignItem = TripItem::factory()->create();

    $this->actingAs($this->user)
        ->delete(route('trips.items.destroy', [$mine, $foreignItem]))
        ->assertNotFound();

    expect($foreignItem->refresh()->exists)->toBeTrue();
});

test('trips are grouped by phase on the index', function () {
    Trip::factory()->for($this->user)->between('2026-10-08', '2026-10-11')->create(['name' => 'Now']);
    Trip::factory()->for($this->user)->between('2026-11-01', '2026-11-03')->create(['name' => 'Soon']);
    Trip::factory()->for($this->user)->between('2026-01-01', '2026-01-05')->create(['name' => 'Before']);
    Trip::factory()->for($this->user)->between('2026-12-01', '2026-12-05')->create(['name' => 'Off', 'status' => 'cancelled']);
    Trip::factory()->create(['name' => 'Not mine']);

    $this->actingAs($this->user)
        ->get(route('trips.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('current', 2)
            ->where('current.0.name', 'Now')
            ->where('current.0.phase', 'ongoing')
            ->where('past.0.name', 'Before')
            ->where('cancelled.0.name', 'Off'),
        );
});

test('trip related tasks appear on the trip and survive trip deletion', function () {
    $trip = Trip::factory()->for($this->user)->create();

    $this->actingAs($this->user)->post(route('tasks.store'), [
        'title' => 'Check in online',
        'priority' => 'normal',
        'category' => 'travel',
        'related_type' => 'trip',
        'related_id' => $trip->id,
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->user)
        ->get(route('trips.show', $trip))
        ->assertInertia(fn (Assert $page) => $page->where('tasks.0.title', 'Check in online'));

    $this->actingAs($this->user)->delete(route('trips.destroy', $trip))->assertRedirect(route('trips.index'));

    expect(PersonalTask::sole()->related_id)->toBeNull();
});

test('today alerts about upcoming and ongoing trips', function () {
    Trip::factory()->for($this->user)->between('2026-10-12', '2026-10-14')->create(['name' => 'Porto']);
    Trip::factory()->for($this->user)->between('2026-10-08', '2026-10-10')->create(['destination' => 'Sevilla']);
    Trip::factory()->for($this->user)->between('2026-12-20', '2026-12-28')->create(['name' => 'Far']);
    Trip::factory()->for($this->user)->between('2026-10-11', '2026-10-12')->create(['name' => 'Cancelled', 'status' => 'cancelled']);

    $this->actingAs($this->user)
        ->get(route('today'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('today.alerts', 2)
            ->where('today.alerts.0.title', 'You are in Sevilla')
            ->where('today.alerts.0.description', 'Day 2 of 3')
            ->where('today.alerts.1.title', '“Porto” in 3 days'),
        );

    $this->user->update(['trip_reminders_enabled' => false]);

    $this->actingAs($this->user)
        ->get(route('today'))
        ->assertInertia(fn (Assert $page) => $page->has('today.alerts', 0));
});
