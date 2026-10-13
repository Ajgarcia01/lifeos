<?php

use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\HealthGoal;
use App\Models\PersonalTask;
use App\Models\User;
use App\Models\Workout;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Friday 9 October 2026, 10:00 in Madrid.
    $this->travelTo(now()->parse('2026-10-09 08:00:00', 'UTC'));
    $this->user = User::factory()->create(['timezone' => 'Europe/Madrid', 'week_starts_on' => 1]);
});

function workoutPayload(array $overrides = []): array
{
    return array_merge([
        'workout_date' => '2026-10-08',
        'type' => 'running',
        'title' => 'Tempo run',
        'distance' => 10,
        'duration_minutes' => 52.5,
        'calories' => null,
        'rpe' => 7,
        'notes' => null,
    ], $overrides);
}

test('guests cannot open health', function () {
    $this->get(route('health.index'))->assertRedirect(route('login'));
});

test('a workout is stored with normalised units', function () {
    $this->actingAs($this->user)
        ->post(route('health.workouts.store'), workoutPayload())
        ->assertSessionHasNoErrors();

    $workout = Workout::sole();

    expect((float) $workout->distance_km)->toBe(10.0)
        ->and($workout->duration_seconds)->toBe(3150)
        ->and($workout->user_id)->toBe($this->user->id);
});

test('imperial distances are converted to kilometres', function () {
    $this->user->update(['units' => 'imperial']);

    $this->actingAs($this->user)
        ->post(route('health.workouts.store'), workoutPayload(['distance' => 5]))
        ->assertSessionHasNoErrors();

    expect((float) Workout::sole()->distance_km)->toBe(8.05);
});

test('strength workouts do not keep a distance', function () {
    $this->actingAs($this->user)
        ->post(route('health.workouts.store'), workoutPayload(['type' => 'strength', 'distance' => 3]))
        ->assertSessionHasNoErrors();

    expect(Workout::sole()->distance_km)->toBeNull();
});

test('workout validation rejects bad values', function () {
    $this->actingAs($this->user)
        ->post(route('health.workouts.store'), workoutPayload([
            'type' => 'yoga-on-mars',
            'rpe' => 11,
            'distance' => -2,
            'workout_date' => '09/10/2026',
            'title' => '',
        ]))
        ->assertSessionHasErrors(['type', 'rpe', 'distance', 'workout_date', 'title']);
});

test('users cannot change workouts, goals or habits of others', function () {
    $workout = Workout::factory()->create();
    $goal = HealthGoal::factory()->create();
    $habit = Habit::factory()->create();

    $this->actingAs($this->user)->put(route('health.workouts.update', $workout), workoutPayload())->assertNotFound();
    $this->actingAs($this->user)->delete(route('health.workouts.destroy', $workout))->assertNotFound();
    $this->actingAs($this->user)->delete(route('health.goals.destroy', $goal))->assertNotFound();
    $this->actingAs($this->user)->delete(route('health.habits.destroy', $habit))->assertNotFound();
    $this->actingAs($this->user)->post(route('health.habits.toggle', $habit), ['date' => '2026-10-09'])->assertNotFound();

    expect(Workout::count())->toBe(1)->and(HealthGoal::count())->toBe(1)->and(HabitLog::count())->toBe(0);
});

test('the weekly summary follows the user week start', function () {
    Workout::factory()->for($this->user)->on('2026-10-04')->create(['distance_km' => 5]); // Sunday
    Workout::factory()->for($this->user)->on('2026-10-05')->create(['distance_km' => 8]); // Monday
    Workout::factory()->for($this->user)->strength()->on('2026-10-07')->create();
    Workout::factory()->on('2026-10-06')->create(); // someone else

    $this->actingAs($this->user)
        ->get(route('health.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('health/Index')
            ->where('week.start', '2026-10-05')
            ->where('week.sessions', 2)
            ->where('week.distance_km', 8),
        );

    $this->user->update(['week_starts_on' => 0]);

    $this->actingAs($this->user)
        ->get(route('health.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('week.start', '2026-10-04')
            ->where('week.sessions', 3)
            ->where('week.distance_km', 13),
        );
});

test('a habit can be toggled once per day', function () {
    $habit = Habit::factory()->for($this->user)->create();

    $this->actingAs($this->user)->post(route('health.habits.toggle', $habit), ['date' => '2026-10-09'])->assertRedirect();
    expect($habit->logs()->count())->toBe(1);

    $this->actingAs($this->user)->post(route('health.habits.toggle', $habit), ['date' => '2026-10-09']);
    expect($habit->logs()->count())->toBe(0);

    $this->actingAs($this->user)->post(route('health.habits.toggle', $habit), ['date' => '2026-10-09']);
    expect(HabitLog::sole()->user_id)->toBe($this->user->id);
});

test('habits cannot be logged in the future', function () {
    $habit = Habit::factory()->for($this->user)->create();

    $this->actingAs($this->user)
        ->post(route('health.habits.toggle', $habit), ['date' => '2026-10-10'])
        ->assertSessionHasErrors('date');
});

test('weekly habit progress is reported', function () {
    $habit = Habit::factory()->for($this->user)->weekly(3)->create(['name' => 'Gym']);
    $toggle = fn (string $date) => $this->actingAs($this->user)->post(route('health.habits.toggle', $habit), ['date' => $date]);
    $toggle('2026-10-05');
    $toggle('2026-10-07');
    $toggle('2026-10-02'); // previous week

    $this->actingAs($this->user)
        ->get(route('health.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('habits.0.name', 'Gym')
            ->where('habits.0.weekly_target', 3)
            ->where('habits.0.completed_this_week', 2)
            ->where('habits.0.days.0.done', true)
            ->where('habits.0.days.6.future', true),
        );
});

test('weekly habits need a target', function () {
    $this->actingAs($this->user)
        ->post(route('health.habits.store'), ['name' => 'Swim', 'frequency' => 'weekly', 'target_per_week' => null, 'active' => true])
        ->assertSessionHasErrors('target_per_week');
});

test('goals can be created and linked to tasks', function () {
    $this->actingAs($this->user)
        ->post(route('health.goals.store'), [
            'title' => 'Valencia marathon',
            'type' => 'race',
            'status' => 'active',
            'target_date' => '2026-12-06',
            'target_value' => 42.2,
            'current_value' => 30,
            'unit' => 'km',
        ])
        ->assertSessionHasNoErrors();

    $goal = HealthGoal::sole();

    $this->actingAs($this->user)
        ->post(route('tasks.store'), [
            'title' => 'Buy race shoes',
            'priority' => 'normal',
            'category' => 'sport',
            'related_type' => 'health_goal',
            'related_id' => $goal->id,
        ])
        ->assertSessionHasNoErrors();

    $task = PersonalTask::sole();
    expect($task->related->is($goal))->toBeTrue();

    // Deleting the goal keeps the task but removes the link.
    $this->actingAs($this->user)->delete(route('health.goals.destroy', $goal));
    expect($task->refresh()->related_type)->toBeNull();
});

test('tasks cannot be linked to another user goal', function () {
    $goal = HealthGoal::factory()->create();

    $this->actingAs($this->user)
        ->post(route('tasks.store'), [
            'title' => 'Sneaky',
            'priority' => 'normal',
            'category' => 'sport',
            'related_type' => 'health_goal',
            'related_id' => $goal->id,
        ])
        ->assertSessionHasErrors('related_id');
});

test('today shows a health snapshot and nearby goal alerts', function () {
    $this->user->update(['weekly_workout_target' => 4]);
    Workout::factory()->for($this->user)->on('2026-10-06')->create(['distance_km' => 6.5]);
    Habit::factory()->for($this->user)->create(['name' => 'Stretch']);
    HealthGoal::factory()->for($this->user)->create(['title' => '10K race', 'type' => 'race', 'target_date' => '2026-10-18']);
    HealthGoal::factory()->for($this->user)->create(['title' => 'Far goal', 'target_date' => '2027-06-01']);

    $this->actingAs($this->user)
        ->get(route('today'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('today.health.sessions', 1)
            ->where('today.health.target', 4)
            ->where('today.health.distance_km', 6.5)
            ->where('today.health.habits.0.name', 'Stretch')
            ->where('today.health.next_goal.title', '10K race')
            ->has('today.alerts', 1)
            ->where('today.alerts.0.title', '“10K race” in 9 days'),
        );
});
