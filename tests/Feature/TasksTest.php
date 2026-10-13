<?php

use App\Models\PersonalTask;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(now()->parse('2026-10-09 10:00:00', 'UTC'));
    $this->user = User::factory()->create(['timezone' => 'Europe/Madrid']);
});

function taskPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Buy flowers',
        'description' => null,
        'due_date' => '2026-10-10',
        'due_time' => null,
        'priority' => 'normal',
        'category' => 'personal',
        'related_type' => null,
        'related_id' => null,
    ], $overrides);
}

test('a user can create a task', function () {
    $this->actingAs($this->user)
        ->post(route('tasks.store'), taskPayload())
        ->assertSessionHasNoErrors();

    $task = PersonalTask::sole();

    expect($task->user_id)->toBe($this->user->id)
        ->and($task->due_date->toDateString())->toBe('2026-10-10');
});

test('task validation rejects bad input', function () {
    $this->actingAs($this->user)
        ->post(route('tasks.store'), taskPayload([
            'title' => '',
            'priority' => 'urgent',
            'due_date' => 'tomorrow',
            'related_type' => 'invoice',
        ]))
        ->assertSessionHasErrors(['title', 'priority', 'due_date', 'related_type']);
});

test('a due time requires a due date', function () {
    $this->actingAs($this->user)
        ->post(route('tasks.store'), taskPayload(['due_date' => null, 'due_time' => '10:00']))
        ->assertSessionHasErrors('due_date');
});

test('tasks can be completed and reopened', function () {
    $task = PersonalTask::factory()->for($this->user)->create();

    $this->actingAs($this->user)->patch(route('tasks.complete', $task))->assertRedirect();
    expect($task->refresh()->completed_at)->not->toBeNull();

    $this->actingAs($this->user)->patch(route('tasks.reopen', $task))->assertRedirect();
    expect($task->refresh()->completed_at)->toBeNull();
});

test('users cannot read or change tasks of other users', function () {
    $task = PersonalTask::factory()->create();

    $this->actingAs($this->user)->patch(route('tasks.complete', $task))->assertNotFound();
    $this->actingAs($this->user)->put(route('tasks.update', $task), taskPayload())->assertNotFound();
    $this->actingAs($this->user)->delete(route('tasks.destroy', $task))->assertNotFound();

    $this->actingAs($this->user)
        ->get(route('tasks.index'))
        ->assertInertia(fn (Assert $page) => $page->has('tasks', 0));

    expect($task->refresh()->completed_at)->toBeNull();
});

test('task filters split pending work by due date', function () {
    PersonalTask::factory()->for($this->user)->due('2026-10-08')->create(['title' => 'Overdue']);
    PersonalTask::factory()->for($this->user)->due('2026-10-09')->create(['title' => 'Today']);
    PersonalTask::factory()->for($this->user)->due('2026-10-20')->create(['title' => 'Later']);
    PersonalTask::factory()->for($this->user)->create(['title' => 'Someday']);
    PersonalTask::factory()->for($this->user)->completed()->create(['title' => 'Done']);

    $titles = fn (string $filter) => collect(
        $this->actingAs($this->user)->get(route('tasks.index', ['filter' => $filter]))->inertiaProps('tasks')
    )->pluck('title')->all();

    expect($titles('pending'))->toBe(['Overdue', 'Today', 'Later', 'Someday'])
        ->and($titles('today'))->toBe(['Overdue', 'Today'])
        ->and($titles('upcoming'))->toBe(['Later'])
        ->and($titles('someday'))->toBe(['Someday'])
        ->and($titles('completed'))->toBe(['Done']);
});

test('overdue status respects the user timezone', function () {
    // 23:30 UTC on 9 Oct is already 10 Oct in Madrid.
    $this->travelTo(now()->parse('2026-10-09 23:30:00', 'UTC'));

    $task = PersonalTask::factory()->for($this->user)->due('2026-10-09')->create();
    $laterToday = PersonalTask::factory()->for($this->user)->due('2026-10-10', '09:00')->create();
    $earlierToday = PersonalTask::factory()->for($this->user)->due('2026-10-10', '01:00')->create();

    $now = $this->user->localNow();

    expect($task->isOverdue($now))->toBeTrue()
        ->and($laterToday->isOverdue($now))->toBeFalse()
        ->and($earlierToday->isOverdue($now))->toBeTrue();
});
