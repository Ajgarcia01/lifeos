<?php

use App\Enums\SyncStatus;
use App\Jobs\SyncGoogleCalendar;
use App\Models\GoogleAccount;
use App\Models\PersonalEvent;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function () {
    config([
        'services.google.client_id' => 'test-client',
        'services.google.client_secret' => 'test-secret',
    ]);

    $this->travelTo(now()->parse('2026-10-09 08:00:00', 'UTC'));
    $this->user = User::factory()->create(['timezone' => 'Europe/Madrid']);
});

function googleEvents(array $items, ?string $next = null): array
{
    return array_filter(['items' => $items, 'nextPageToken' => $next]);
}

function timedGoogleEvent(string $id, string $start, string $end, array $extra = []): array
{
    return array_merge([
        'id' => $id,
        'status' => 'confirmed',
        'summary' => 'Event '.$id,
        'start' => ['dateTime' => $start],
        'end' => ['dateTime' => $end],
        'htmlLink' => 'https://www.google.com/calendar/event?eid='.$id,
    ], $extra);
}

test('the settings page never exposes tokens', function () {
    GoogleAccount::factory()->for($this->user)->create(['email' => 'me@gmail.com']);

    $this->actingAs($this->user)
        ->get(route('integrations.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Integrations')
            ->where('google.configured', true)
            ->where('google.account.email', 'me@gmail.com')
            ->missing('google.account.access_token')
            ->missing('google.account.refresh_token'))
        ->assertDontSee('test-access-token')
        ->assertDontSee('test-refresh-token');
});

test('the old google settings url redirects to integrations', function () {
    $this->actingAs($this->user)
        ->get('/settings/google')
        ->assertRedirect(route('integrations.edit'));
});

test('tokens are encrypted at rest', function () {
    GoogleAccount::factory()->for($this->user)->create();

    $row = DB::table('google_accounts')->first();

    expect($row->access_token)->not->toBe('test-access-token')
        ->and($row->refresh_token)->not->toBe('test-refresh-token');
});

test('connecting redirects to google asking for read-only calendar access', function () {
    $response = $this->actingAs($this->user)->get(route('google.redirect'));

    $location = $response->headers->get('Location');

    expect($location)->toStartWith('https://accounts.google.com/')
        ->and(urldecode($location))->toContain('calendar.readonly')
        ->and($location)->toContain('access_type=offline');
});

test('connecting is unavailable when google is not configured', function () {
    config(['services.google.client_id' => null]);

    $this->actingAs($this->user)->get(route('google.redirect'))->assertNotFound();

    $this->actingAs($this->user)
        ->get(route('integrations.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('google.configured', false));
});

test('the oauth callback stores the account and syncs', function () {
    $googleUser = (new SocialiteUser)
        ->setRaw(['sub' => 'g-123'])
        ->map(['id' => 'g-123', 'email' => 'me@gmail.com'])
        ->setToken('fresh-access')
        ->setRefreshToken('fresh-refresh')
        ->setExpiresIn(3600)
        ->setApprovedScopes(['openid', 'email', 'https://www.googleapis.com/auth/calendar.readonly']);

    Socialite::shouldReceive('driver->user')->andReturn($googleUser);
    Http::fake(['www.googleapis.com/*' => Http::response(googleEvents([
        timedGoogleEvent('a1', '2026-10-10T10:00:00+02:00', '2026-10-10T11:00:00+02:00'),
    ]))]);

    $this->actingAs($this->user)
        ->get(route('google.callback', ['code' => 'abc', 'state' => 'x']))
        ->assertRedirect(route('integrations.edit'));

    $account = GoogleAccount::sole();

    expect($account->user_id)->toBe($this->user->id)
        ->and($account->refresh_token)->toBe('fresh-refresh')
        ->and($account->last_sync_status)->toBe(SyncStatus::Success)
        ->and(PersonalEvent::sole()->source->value)->toBe('google');
});

test('a callback without calendar permission does not connect', function () {
    $googleUser = (new SocialiteUser)
        ->map(['id' => 'g-1', 'email' => 'me@gmail.com'])
        ->setToken('t')
        ->setApprovedScopes(['openid', 'email']);

    Socialite::shouldReceive('driver->user')->andReturn($googleUser);

    $this->actingAs($this->user)->get(route('google.callback', ['code' => 'abc']));

    expect(GoogleAccount::count())->toBe(0);
});

test('sync maps timed and all-day events and never duplicates them', function () {
    $account = GoogleAccount::factory()->for($this->user)->create();

    Http::fake(['www.googleapis.com/*' => Http::response(googleEvents([
        timedGoogleEvent('t1', '2026-10-10T10:00:00+02:00', '2026-10-10T11:30:00+02:00', ['location' => 'Madrid']),
        ['id' => 'd1', 'status' => 'confirmed', 'summary' => 'Holiday', 'start' => ['date' => '2026-10-12'], 'end' => ['date' => '2026-10-15']],
        ['id' => 'x1', 'status' => 'cancelled'],
    ]))]);

    SyncGoogleCalendar::dispatchSync($account);
    SyncGoogleCalendar::dispatchSync($account);

    expect(PersonalEvent::count())->toBe(2);

    $timed = PersonalEvent::where('external_id', 't1')->sole();
    expect($timed->starts_at->toDateTimeString())->toBe('2026-10-10 08:00:00')
        ->and($timed->location)->toBe('Madrid')
        ->and($timed->user_id)->toBe($this->user->id)
        ->and($timed->metadata['html_link'])->toStartWith('https://');

    $allDay = PersonalEvent::where('external_id', 'd1')->sole();
    expect($allDay->all_day)->toBeTrue()
        ->and($allDay->starts_at->toDateString())->toBe('2026-10-12')
        ->and($allDay->ends_at->toDateString())->toBe('2026-10-14');
});

test('changes and deletions in google are mirrored', function () {
    $account = GoogleAccount::factory()->for($this->user)->create();

    Http::fakeSequence('www.googleapis.com/*')
        ->push(googleEvents([
            timedGoogleEvent('keep', '2026-10-10T10:00:00Z', '2026-10-10T11:00:00Z'),
            timedGoogleEvent('gone', '2026-10-11T10:00:00Z', '2026-10-11T11:00:00Z'),
        ]))
        ->push(googleEvents([
            timedGoogleEvent('keep', '2026-10-10T12:00:00Z', '2026-10-10T13:00:00Z', ['summary' => 'Moved']),
        ]));

    SyncGoogleCalendar::dispatchSync($account);
    SyncGoogleCalendar::dispatchSync($account);

    $event = PersonalEvent::sole();

    expect($event->external_id)->toBe('keep')
        ->and($event->title)->toBe('Moved')
        ->and($event->starts_at->format('H:i'))->toBe('12:00');
});

test('paginated responses are fully read', function () {
    $account = GoogleAccount::factory()->for($this->user)->create();

    Http::fakeSequence('www.googleapis.com/*')
        ->push(googleEvents([timedGoogleEvent('p1', '2026-10-10T10:00:00Z', '2026-10-10T11:00:00Z')], 'page-2'))
        ->push(googleEvents([timedGoogleEvent('p2', '2026-10-11T10:00:00Z', '2026-10-11T11:00:00Z')]));

    SyncGoogleCalendar::dispatchSync($account);

    expect(PersonalEvent::count())->toBe(2);
});

test('expired access tokens are refreshed', function () {
    $account = GoogleAccount::factory()->for($this->user)->expiredToken()->create();

    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'renewed', 'expires_in' => 3600]),
        'www.googleapis.com/*' => Http::response(googleEvents([])),
    ]);

    SyncGoogleCalendar::dispatchSync($account);

    expect($account->refresh()->access_token)->toBe('renewed')
        ->and($account->last_sync_status)->toBe(SyncStatus::Success);

    Http::assertSent(fn ($request) => $request->url() !== 'https://oauth2.googleapis.com/token'
        || $request['grant_type'] === 'refresh_token');
});

test('a revoked refresh token asks the user to reconnect without losing the account', function () {
    $account = GoogleAccount::factory()->for($this->user)->expiredToken()->create();
    PersonalEvent::factory()->for($this->user)->create();

    Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);

    SyncGoogleCalendar::dispatchSync($account);

    expect($account->refresh()->last_sync_status)->toBe(SyncStatus::Reconnect)
        ->and($account->last_sync_error)->not->toContain('invalid_grant')
        ->and(GoogleAccount::count())->toBe(1);
});

test('api failures are recorded for the user', function () {
    $account = GoogleAccount::factory()->for($this->user)->create();

    Http::fake(['www.googleapis.com/*' => Http::response([], 500)]);

    SyncGoogleCalendar::dispatchSync($account);

    expect($account->refresh()->last_sync_status)->toBe(SyncStatus::Failed);
});

test('sync now reports the result', function () {
    $account = GoogleAccount::factory()->for($this->user)->create();
    Http::fake(['www.googleapis.com/*' => Http::response(googleEvents([]))]);

    $this->actingAs($this->user)
        ->from(route('integrations.edit'))
        ->post(route('google.sync'))
        ->assertRedirect(route('integrations.edit'));

    expect($account->refresh()->last_synced_at)->not->toBeNull();
});

test('disconnecting revokes, removes the account and its events but keeps local ones', function () {
    $account = GoogleAccount::factory()->for($this->user)->create();
    $google = PersonalEvent::factory()->for($this->user)->create();
    $google->forceFill(['google_account_id' => $account->id, 'source' => 'google', 'external_id' => 'g', 'calendar_id' => 'primary'])->save();
    $local = PersonalEvent::factory()->for($this->user)->create();

    Http::fake(['oauth2.googleapis.com/revoke' => Http::response([], 200)]);

    $this->actingAs($this->user)->delete(route('google.destroy'))->assertRedirect(route('integrations.edit'));

    expect(GoogleAccount::count())->toBe(0)
        ->and(PersonalEvent::pluck('id')->all())->toBe([$local->id]);

    Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/revoke');
});

test('the sync command queues every account and the scheduler runs it hourly', function () {
    Queue::fake();
    GoogleAccount::factory()->count(2)->create();

    $this->artisan('google:calendar-sync')->assertSuccessful();

    Queue::assertPushed(SyncGoogleCalendar::class, 2);

    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command ?? '', 'google:calendar-sync'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 * * * *');
});

test('google events are shown as read-only on the calendar', function () {
    $account = GoogleAccount::factory()->for($this->user)->create();
    $event = PersonalEvent::factory()->for($this->user)->at('2026-10-15 09:00:00', '2026-10-15 10:00:00')->create();
    $event->forceFill(['google_account_id' => $account->id, 'source' => 'google', 'external_id' => 'g', 'calendar_id' => 'primary'])->save();

    $this->actingAs($this->user)
        ->get(route('calendar', ['month' => '2026-10']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('events.0.source', 'google')
            ->where('events.0.editable', false)
            ->where('hasGoogleAccount', true),
        );
});
