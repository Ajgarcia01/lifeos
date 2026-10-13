<?php

use App\Models\GoogleAccount;
use App\Models\Habit;
use App\Models\HealthGoal;
use App\Models\Memory;
use App\Models\Person;
use App\Models\PersonalDocument;
use App\Models\PersonalEvent;
use App\Models\PersonalTask;
use App\Models\Trip;
use App\Models\TripItem;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
| Phase 7 hardening: authorization sweep, cross-user related entities,
| timezone/date boundaries, file access and Google edge cases.
*/

beforeEach(function () {
    Storage::fake('local');
    $this->travelTo(now()->parse('2026-10-09 08:00:00', 'UTC'));
    $this->user = User::factory()->create(['timezone' => 'Europe/Madrid']);
    $this->other = User::factory()->create();
});

test('every application route requires authentication', function () {
    $public = [
        '/', 'up', 'login', 'logout', 'register', 'forgot-password', 'reset-password', 'reset-password/{token}',
        'two-factor-challenge', 'storage/{path}', '_boost/browser-logs',
    ];

    $unprotected = collect(Route::getRoutes()->getRoutes())
        ->reject(fn ($route) => in_array($route->uri(), $public, true) || str_starts_with($route->uri(), '_'))
        ->reject(fn ($route) => collect($route->gatherMiddleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'auth')))
        ->map(fn ($route) => implode('|', $route->methods()).' '.$route->uri())
        ->values()
        ->all();

    expect($unprotected)->toBe([]);
});

test('guests are redirected from every record route', function (string $method, string $name, array $params) {
    $this->{$method}(route($name, $params))->assertRedirect(route('login'));
})->with([
    ['get', 'calendar', []],
    ['get', 'tasks.index', []],
    ['patch', 'tasks.complete', [1]],
    ['delete', 'events.destroy', [1]],
    ['get', 'health.index', []],
    ['put', 'health.weekly-target', []],
    ['post', 'health.habits.toggle', [1]],
    ['get', 'trips.show', [1]],
    ['delete', 'trips.items.destroy', [1, 1]],
    ['get', 'people.show', [1]],
    ['get', 'documents.index', []],
    ['get', 'memory.index', []],
    ['post', 'google.sync', []],
    ['delete', 'google.destroy', []],
    ['get', 'google.callback', []],
]);

test('cross-user updates return 404 even when the payload is invalid', function (string $model, string $route, string $param) {
    $record = $model::factory()->for($this->other)->create();

    // An empty payload must not reveal that the id exists (no validation errors before authorization).
    $this->actingAs($this->user)
        ->put(route($route, [$param => $record]), [])
        ->assertNotFound();
})->with([
    'task' => [PersonalTask::class, 'tasks.update', 'task'],
    'event' => [PersonalEvent::class, 'events.update', 'event'],
    'person' => [Person::class, 'people.update', 'person'],
    'trip' => [Trip::class, 'trips.update', 'trip'],
    'document' => [PersonalDocument::class, 'documents.update', 'document'],
    'memory' => [Memory::class, 'memory.update', 'memory'],
    'workout' => [Workout::class, 'health.workouts.update', 'workout'],
    'goal' => [HealthGoal::class, 'health.goals.update', 'goal'],
    'habit' => [Habit::class, 'health.habits.update', 'habit'],
]);

test('cross-user trip item store returns 404 even when the payload is invalid', function () {
    $trip = Trip::factory()->for($this->other)->create();

    $this->actingAs($this->user)->post(route('trips.items.store', $trip), [])->assertNotFound();
});

test('cross-user deletes, toggles and item actions are 404 and change nothing', function () {
    $habit = Habit::factory()->for($this->other)->create();
    $trip = Trip::factory()->for($this->other)->create();
    $item = TripItem::factory()->for($trip)->create();
    $person = Person::factory()->for($this->other)->create();
    $memory = Memory::factory()->for($this->other)->create();

    $this->actingAs($this->user)->post(route('health.habits.toggle', $habit), ['date' => '2026-10-09'])->assertNotFound();
    $this->actingAs($this->user)->post(route('health.habits.toggle', $habit), [])->assertNotFound();
    $this->actingAs($this->user)->delete(route('trips.items.destroy', [$trip, $item]))->assertNotFound();
    $this->actingAs($this->user)->get(route('people.show', $person))->assertNotFound();
    $this->actingAs($this->user)->delete(route('people.destroy', $person))->assertNotFound();
    $this->actingAs($this->user)->delete(route('memory.destroy', $memory))->assertNotFound();
    $this->actingAs($this->user)->get(route('trips.show', $trip))->assertNotFound();

    expect($habit->logs()->count())->toBe(0)
        ->and(TripItem::whereKey($item->id)->exists())->toBeTrue()
        ->and(Person::whereKey($person->id)->exists())->toBeTrue()
        ->and(Memory::whereKey($memory->id)->exists())->toBeTrue();
});

test('tasks cannot be linked to another user trip, person or document', function (string $type, string $model) {
    $foreign = $model::factory()->for($this->other)->create();

    $this->actingAs($this->user)
        ->post(route('tasks.store'), [
            'title' => 'Sneaky link',
            'priority' => 'normal',
            'category' => 'personal',
            'related_type' => $type,
            'related_id' => $foreign->id,
        ])
        ->assertSessionHasErrors('related_id');

    expect(PersonalTask::count())->toBe(0);
})->with([
    ['trip', Trip::class],
    ['person', Person::class],
    ['document', PersonalDocument::class],
]);

test('a task cannot be re-linked to another user record on update', function () {
    $task = PersonalTask::factory()->for($this->user)->create();
    $foreign = Trip::factory()->for($this->other)->create();

    $this->actingAs($this->user)
        ->put(route('tasks.update', $task), [
            'title' => 'x', 'priority' => 'normal', 'category' => 'personal',
            'related_type' => 'trip', 'related_id' => $foreign->id,
        ])
        ->assertSessionHasErrors('related_id');

    expect($task->refresh()->related_id)->toBeNull();
});

test('a person page never lists tasks of other users', function () {
    $person = Person::factory()->for($this->user)->create();
    // Forged row: another user's task pointing at this person.
    $foreignTask = PersonalTask::factory()->for($this->other)->create(['title' => 'Foreign']);
    $foreignTask->forceFill(['related_type' => 'person', 'related_id' => $person->id])->save();

    $titles = collect($this->actingAs($this->user)->get(route('people.show', $person))->inertiaProps('tasks'))->pluck('title');

    expect($titles)->not->toContain('Foreign');
});

test('memory tag filter cannot surface another user memories', function () {
    $this->actingAs($this->other)->post(route('memory.store'), ['content' => 'Private', 'tags' => ['secret']]);

    $memories = $this->actingAs($this->user)->get(route('memory.index', ['tag' => 'secret']))->inertiaProps('memories');

    expect($memories)->toBe([]);
});

test('the calendar month grid uses the user timezone at month boundaries', function () {
    $user = User::factory()->create(['timezone' => 'America/Los_Angeles', 'week_starts_on' => 1]);
    // 1 Nov 06:00 UTC = 31 Oct 23:00 in Los Angeles.
    PersonalEvent::factory()->for($user)->at('2026-11-01 06:00:00', '2026-11-01 06:30:00')->create(['title' => 'Halloween late']);

    $events = $this->actingAs($user)->get(route('calendar', ['month' => '2026-10']))->inertiaProps('events');

    expect(collect($events)->pluck('title'))->toContain('Halloween late');
});

test('habits can be logged for the local today when it is already tomorrow in UTC', function () {
    // 08:00 UTC on 9 Oct is 21:00 on 9 Oct in Auckland (UTC+13) -> move to 12:00 UTC = 01:00 on 10 Oct.
    $this->travelTo(now()->parse('2026-10-09 12:00:00', 'UTC'));
    $user = User::factory()->create(['timezone' => 'Pacific/Auckland']);
    $habit = Habit::factory()->for($user)->create();

    $this->actingAs($user)->post(route('health.habits.toggle', $habit), ['date' => '2026-10-10'])->assertSessionHasNoErrors();
    $this->actingAs($user)->post(route('health.habits.toggle', $habit), ['date' => '2026-10-11'])->assertSessionHasErrors('date');

    expect($habit->logs()->count())->toBe(1);
});

test('last seen cannot be in the local future', function () {
    $this->actingAs($this->user)
        ->post(route('people.store'), ['name' => 'Ana', 'last_seen_on' => '2026-10-10'])
        ->assertSessionHasErrors('last_seen_on');
});

test('a timed event crossing midnight without an end date ends the next day', function () {
    $payload = [
        'title' => 'Late show', 'category' => 'personal', 'all_day' => false,
        'start_date' => '2026-10-10', 'start_time' => '22:00', 'end_date' => null, 'end_time' => '01:00',
    ];

    $this->actingAs($this->user)->post(route('events.store'), $payload)->assertSessionHasNoErrors();

    $event = PersonalEvent::sole();
    expect($event->starts_at->toDateTimeString())->toBe('2026-10-10 20:00:00')
        ->and($event->ends_at->toDateTimeString())->toBe('2026-10-10 23:00:00');

    // An explicit end date earlier than the start is still rejected.
    $this->actingAs($this->user)
        ->post(route('events.store'), [...$payload, 'end_date' => '2026-10-10'])
        ->assertSessionHasErrors('end_time');
});

test('events in a DST gap are stored at a real instant', function () {
    // 29 March 2026 02:30 does not exist in Madrid (clocks jump 02:00 -> 03:00).
    $this->actingAs($this->user)->post(route('events.store'), [
        'title' => 'Gap', 'category' => 'personal', 'all_day' => false,
        'start_date' => '2026-03-29', 'start_time' => '02:30', 'end_date' => null, 'end_time' => null,
    ])->assertSessionHasNoErrors();

    expect(PersonalEvent::sole()->starts_at->toDateTimeString())->toBe('2026-03-29 01:30:00');
});

test('document file route returns 404 when the record has no file or the file is gone', function () {
    $withoutFile = PersonalDocument::factory()->for($this->user)->create();

    $this->actingAs($this->user)->get(route('documents.file', $withoutFile))->assertNotFound();

    $this->actingAs($this->user)->post(route('documents.store'), [
        'name' => 'Scan', 'type' => 'other', 'file' => UploadedFile::fake()->image('scan.png'),
    ])->assertSessionHasNoErrors();
    $document = PersonalDocument::latest('id')->first();
    Storage::disk('local')->delete($document->file_path);

    $this->actingAs($this->user)->get(route('documents.file', $document))->assertNotFound();
});

test('a file disguised with an allowed extension is rejected', function () {
    // A real temp file (fake files report a MIME type derived from the name, not the content).
    $path = tempnam(sys_get_temp_dir(), 'qa');
    file_put_contents($path, '<!DOCTYPE html><html><body><script>alert(1)</script></body></html>');
    $fake = new UploadedFile($path, 'evil.pdf', 'application/pdf', null, true);

    $this->actingAs($this->user)
        ->post(route('documents.store'), ['name' => 'Evil', 'type' => 'other', 'file' => $fake])
        ->assertSessionHasErrors('file');
});

test('deleting the account removes private document files', function () {
    $this->actingAs($this->user)->post(route('documents.store'), [
        'name' => 'Passport', 'type' => 'passport', 'file' => UploadedFile::fake()->create('p.pdf', 10, 'application/pdf'),
    ]);
    $path = PersonalDocument::sole()->file_path;

    $this->actingAs($this->user)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

    Storage::disk('local')->assertMissing($path);
    expect(User::whereKey($this->user->id)->exists())->toBeFalse();
});

test('google sync without a connection is 404 and disconnect only touches the own account', function () {
    Http::fake();
    $foreign = GoogleAccount::factory()->for($this->other)->create();

    $this->actingAs($this->user)->post(route('google.sync'))->assertNotFound();
    $this->actingAs($this->user)->delete(route('google.destroy'))->assertRedirect(route('integrations.edit'));

    expect(GoogleAccount::whereKey($foreign->id)->exists())->toBeTrue();
    Http::assertNothingSent();
});

test('google events of another user never appear on the calendar', function () {
    $account = GoogleAccount::factory()->for($this->other)->create();
    $event = PersonalEvent::factory()->for($this->other)->at('2026-10-09 10:00:00')->create(['title' => 'Their meeting']);
    $event->forceFill(['source' => 'google', 'google_account_id' => $account->id, 'external_id' => 'x'])->save();

    $events = $this->actingAs($this->user)->get(route('calendar'))->inertiaProps('events');

    expect(collect($events)->pluck('title'))->not->toContain('Their meeting');
});

test('weekly target and preferences reject out-of-range values', function () {
    $this->actingAs($this->user)->put(route('health.weekly-target'), ['weekly_workout_target' => 0])->assertSessionHasErrors('weekly_workout_target');
    $this->actingAs($this->user)->put(route('health.weekly-target'), ['weekly_workout_target' => 15])->assertSessionHasErrors('weekly_workout_target');

    $this->actingAs($this->user)->patch(route('preferences.update'), [
        'timezone' => 'Mars/Olympus', 'locale' => 'xx', 'date_format' => 'nope', 'week_starts_on' => 3, 'units' => 'cubits',
        'daily_summary_enabled' => true, 'daily_summary_time' => null,
        'document_reminders_enabled' => true, 'birthday_reminders_enabled' => true, 'trip_reminders_enabled' => true,
    ])->assertSessionHasErrors(['timezone', 'locale', 'date_format', 'week_starts_on', 'units', 'daily_summary_time']);

    expect($this->user->refresh()->timezone)->toBe('Europe/Madrid');
});
