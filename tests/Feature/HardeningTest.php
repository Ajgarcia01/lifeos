<?php

use App\Enums\SyncStatus;
use App\Jobs\SyncGoogleCalendar;
use App\Models\GoogleAccount;
use App\Models\Memory;
use App\Models\PersonalDocument;
use App\Models\PersonalTask;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

test('deleting an account removes private files and revokes google access', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    GoogleAccount::factory()->for($user)->create();
    Http::fake(['oauth2.googleapis.com/revoke' => Http::response([], 200)]);

    $this->actingAs($user)->post(route('documents.store'), [
        'name' => 'Passport',
        'type' => 'passport',
        'file' => UploadedFile::fake()->create('passport.pdf', 20, 'application/pdf'),
    ]);
    $path = PersonalDocument::sole()->file_path;
    Storage::disk('local')->assertExists($path);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    Storage::disk('local')->assertMissing($path);
    expect(User::count())->toBe(0)
        ->and(PersonalDocument::count())->toBe(0)
        ->and(GoogleAccount::count())->toBe(0);

    Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/revoke');
});

test('very long tag names that transliterate into longer slugs are stored safely', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('memory.store'), [
            'content' => 'Something',
            'tags' => [str_repeat('ß', 50)],
        ])
        ->assertSessionHasNoErrors();

    expect(strlen(Memory::sole()->tags->first()->slug))->toBeLessThanOrEqual(60);
});

test('a misconfigured google client is reported as a failure, not as a reconnect', function () {
    $account = GoogleAccount::factory()->expiredToken()->create();

    Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_client'], 401)]);

    SyncGoogleCalendar::dispatchSync($account);

    expect($account->refresh()->last_sync_status)->toBe(SyncStatus::Failed);
});

test('manual sync says so when another sync is already running', function () {
    $user = User::factory()->create();
    $account = GoogleAccount::factory()->for($user)->create();

    $lock = Cache::lock("google-calendar-sync:{$account->id}", 600);
    $lock->get();

    $this->actingAs($user)
        ->from(route('integrations.edit'))
        ->post(route('google.sync'))
        ->assertRedirect(route('integrations.edit'))
        ->assertInertiaFlash('toast.type', 'info');

    $lock->release();

    expect($account->refresh()->last_synced_at)->toBeNull();
});

test('the task form always offers the currently linked item', function () {
    $user = User::factory()->create();
    $old = Trip::factory()->for($user)->create(['name' => 'Very old trip']);
    Trip::factory()->for($user)->count(3)->create();

    PersonalTask::factory()->for($user)->create([
        'related_type' => 'trip',
        'related_id' => $old->id,
    ]);

    $this->actingAs($user)
        ->get(route('tasks.index'))
        ->assertInertia(fn ($page) => $page
            ->where('tasks.0.related.label', 'Very old trip')
            ->where('tasks.0.related.id', $old->id));
});
