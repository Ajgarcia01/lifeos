<?php

use App\Models\PersonalEvent;
use App\Models\PersonalTask;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // 07:00 UTC = 09:00 in Madrid on Friday 9 October 2026.
    $this->travelTo(now()->parse('2026-10-09 07:00:00', 'UTC'));
    $this->user = User::factory()->create(['timezone' => 'Europe/Madrid', 'name' => 'Ana López']);
});

test('today works with no data at all', function () {
    $this->actingAs($this->user)
        ->get(route('today'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Today')
            ->where('today.date', '2026-10-09')
            ->where('today.greeting', 'Good morning')
            ->has('today.events', 0)
            ->has('today.tasks', 0)
            ->has('today.alerts', 0)
            ->has('today.upcoming', 0),
        );
});

test('today lists events of the local day in chronological order', function () {
    PersonalEvent::factory()->for($this->user)->at('2026-10-09 17:00:00')->create(['title' => 'Evening run']);
    PersonalEvent::factory()->for($this->user)->at('2026-10-09 06:30:00')->create(['title' => 'Breakfast']);
    PersonalEvent::factory()->for($this->user)->allDay('2026-10-08', '2026-10-10')->create(['title' => 'Holiday']);
    // 23:30 UTC on the 9th is already the 10th in Madrid: not today.
    PersonalEvent::factory()->for($this->user)->at('2026-10-09 22:30:00')->create(['title' => 'Tomorrow early']);
    PersonalEvent::factory()->at('2026-10-09 09:00:00')->create(['title' => 'Not mine']);

    $this->actingAs($this->user)
        ->get(route('today'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('today.events', 3)
            ->where('today.events.0.title', 'Holiday')
            ->where('today.events.1.title', 'Breakfast')
            ->where('today.events.2.title', 'Evening run'),
        );
});

test('today shows pending tasks and derives task alerts', function () {
    PersonalTask::factory()->for($this->user)->due('2026-10-07')->create(['title' => 'Late']);
    PersonalTask::factory()->for($this->user)->due('2026-10-09', '18:00')->create(['title' => 'Due tonight']);
    PersonalTask::factory()->for($this->user)->create(['title' => 'Whenever']);
    PersonalTask::factory()->for($this->user)->due('2026-10-20')->create(['title' => 'Future']);
    PersonalTask::factory()->for($this->user)->due('2026-10-07')->completed()->create(['title' => 'Done']);

    $this->actingAs($this->user)
        ->get(route('today'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('today.tasks', 3)
            ->where('today.tasks.0.title', 'Late')
            ->where('today.tasks.0.overdue', true)
            ->has('today.alerts', 2)
            ->where('today.alerts.0.title', '1 overdue task')
            ->where('today.alerts.1.title', '1 task due today'),
        );
});

test('completing a task from today removes it from the list', function () {
    $task = PersonalTask::factory()->for($this->user)->due('2026-10-09')->create();

    $this->actingAs($this->user)
        ->from(route('today'))
        ->patch(route('tasks.complete', $task))
        ->assertRedirect(route('today'));

    $this->actingAs($this->user)
        ->get(route('today'))
        ->assertInertia(fn (Assert $page) => $page->has('today.tasks', 0)->has('today.alerts', 0));
});

test('upcoming lists the next events after today', function () {
    PersonalEvent::factory()->for($this->user)->at('2026-10-12 08:00:00')->create(['title' => 'Monday meeting']);
    PersonalEvent::factory()->for($this->user)->at('2026-10-10 08:00:00')->create(['title' => 'Saturday brunch']);
    PersonalEvent::factory()->for($this->user)->at('2026-12-01 08:00:00')->create(['title' => 'Far away']);

    $this->actingAs($this->user)
        ->get(route('today'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('today.upcoming', 2)
            ->where('today.upcoming.0.title', 'Saturday brunch')
            ->where('today.upcoming.1.title', 'Monday meeting'),
        );
});
