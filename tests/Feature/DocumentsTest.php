<?php

use App\Models\PersonalDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    $this->travelTo(now()->parse('2026-10-09 08:00:00', 'UTC'));
    $this->user = User::factory()->create(['timezone' => 'Europe/Madrid']);
});

function documentPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Passport',
        'type' => 'passport',
        'identifier' => 'PAA123456',
        'issued_on' => '2021-03-01',
        'expires_on' => '2031-03-01',
        'reminder_days_before' => 60,
        'notes' => null,
    ], $overrides);
}

test('a document can be stored without an expiry date', function () {
    $this->actingAs($this->user)
        ->post(route('documents.store'), documentPayload(['expires_on' => null, 'issued_on' => null]))
        ->assertSessionHasNoErrors();

    $document = PersonalDocument::sole();

    expect($document->expires_on)->toBeNull()
        ->and($document->expiryStatus('2026-10-09'))->toBe('none');
});

test('identifiers are encrypted at rest and masked for display', function () {
    $this->actingAs($this->user)->post(route('documents.store'), documentPayload());

    $raw = DB::table('personal_documents')->value('identifier');

    expect($raw)->not->toContain('PAA123456')
        ->and(PersonalDocument::sole()->identifier)->toBe('PAA123456')
        ->and(PersonalDocument::sole()->maskedIdentifier())->toBe('•••••3456');
});

test('the full identifier is not sent with the list and is revealed only to the owner', function () {
    $this->actingAs($this->user)->post(route('documents.store'), documentPayload());
    $document = PersonalDocument::sole();

    $this->actingAs($this->user)
        ->get(route('documents.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('documents.0.identifier_masked', '•••••3456')
            ->missing('documents.0.identifier'))
        ->assertDontSee('PAA123456');

    $this->actingAs($this->user)
        ->getJson(route('documents.identifier', $document))
        ->assertOk()
        ->assertJson(['identifier' => 'PAA123456']);

    $this->actingAs(User::factory()->create())
        ->getJson(route('documents.identifier', $document))
        ->assertNotFound();
});

test('an empty identifier on update keeps the stored one unless removal is requested', function () {
    $this->actingAs($this->user)->post(route('documents.store'), documentPayload());
    $document = PersonalDocument::sole();

    $this->actingAs($this->user)->put(route('documents.update', $document), documentPayload(['identifier' => null, 'name' => 'Renamed']));
    expect($document->refresh()->identifier)->toBe('PAA123456')
        ->and($document->name)->toBe('Renamed');

    $this->actingAs($this->user)->put(route('documents.update', $document), documentPayload(['identifier' => 'NEW999']));
    expect($document->refresh()->identifier)->toBe('NEW999');

    $this->actingAs($this->user)->put(route('documents.update', $document), documentPayload(['identifier' => null, 'remove_identifier' => true]));
    expect($document->refresh()->identifier)->toBeNull();
});

test('expiry status uses the reminder window', function () {
    $doc = PersonalDocument::factory()->make(['expires_on' => '2026-11-01', 'reminder_days_before' => 30]);
    expect($doc->expiryStatus('2026-10-09'))->toBe('expiring')
        ->and($doc->daysUntilExpiry('2026-10-09'))->toBe(23);

    $doc->reminder_days_before = 10;
    expect($doc->expiryStatus('2026-10-09'))->toBe('valid');

    $doc->reminder_days_before = null; // falls back to 30 days
    expect($doc->expiryStatus('2026-10-09'))->toBe('expiring')
        ->and($doc->expiryStatus('2026-11-02'))->toBe('expired');
});

test('files are stored privately and only downloadable by the owner', function () {
    $this->actingAs($this->user)
        ->post(route('documents.store'), documentPayload(['file' => UploadedFile::fake()->create('passport.pdf', 200, 'application/pdf')]))
        ->assertSessionHasNoErrors();

    $document = PersonalDocument::sole();
    Storage::disk('local')->assertExists($document->file_path);
    expect($document->file_path)->toStartWith("documents/{$this->user->id}/")
        ->and($document->file_path)->not->toContain('passport');

    $this->actingAs($this->user)
        ->get(route('documents.file', $document))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');

    $this->actingAs(User::factory()->create())
        ->get(route('documents.file', $document))
        ->assertNotFound();
});

test('guests cannot download document files', function () {
    $document = PersonalDocument::factory()->create();

    $this->get(route('documents.file', $document))->assertRedirect(route('login'));
});

test('storage paths are never sent to the browser', function () {
    $this->actingAs($this->user)
        ->post(route('documents.store'), documentPayload(['file' => UploadedFile::fake()->image('scan.png')]));

    $path = PersonalDocument::sole()->file_path;

    $this->actingAs($this->user)
        ->get(route('documents.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('documents/Index')
            ->where('documents.0.file.name', 'scan.png')
            ->missing('documents.0.file_path'))
        ->assertDontSee($path, false);
});

test('uploads are validated by type and size', function () {
    $this->actingAs($this->user)
        ->post(route('documents.store'), documentPayload(['file' => UploadedFile::fake()->create('virus.exe', 10)]))
        ->assertSessionHasErrors('file');

    $this->actingAs($this->user)
        ->post(route('documents.store'), documentPayload(['file' => UploadedFile::fake()->create('huge.pdf', 20000, 'application/pdf')]))
        ->assertSessionHasErrors('file');
});

test('replacing, removing and deleting clean up old files', function () {
    $this->actingAs($this->user)
        ->post(route('documents.store'), documentPayload(['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]));
    $document = PersonalDocument::sole();
    $first = $document->file_path;

    $this->actingAs($this->user)
        ->put(route('documents.update', $document), documentPayload(['file' => UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')]))
        ->assertSessionHasNoErrors();
    $second = $document->refresh()->file_path;

    Storage::disk('local')->assertMissing($first);
    Storage::disk('local')->assertExists($second);

    $this->actingAs($this->user)
        ->put(route('documents.update', $document), documentPayload(['remove_file' => true]));
    Storage::disk('local')->assertMissing($second);
    expect($document->refresh()->file_path)->toBeNull();

    $this->actingAs($this->user)
        ->put(route('documents.update', $document), documentPayload(['file' => UploadedFile::fake()->create('c.pdf', 10, 'application/pdf')]));
    $third = $document->refresh()->file_path;

    $this->actingAs($this->user)->delete(route('documents.destroy', $document));
    Storage::disk('local')->assertMissing($third);
    expect(PersonalDocument::count())->toBe(0);
});

test('documents of other users cannot be changed', function () {
    $document = PersonalDocument::factory()->create();

    $this->actingAs($this->user)->put(route('documents.update', $document), documentPayload())->assertNotFound();
    $this->actingAs($this->user)->delete(route('documents.destroy', $document))->assertNotFound();
});

test('today warns about expired and expiring documents', function () {
    PersonalDocument::factory()->for($this->user)->expiring('2026-10-01')->create(['name' => 'Old ID']);
    PersonalDocument::factory()->for($this->user)->expiring('2026-10-19', 15)->create(['name' => 'Passport']);
    PersonalDocument::factory()->for($this->user)->expiring('2027-10-19')->create(['name' => 'Licence']);
    PersonalDocument::factory()->for($this->user)->create(['name' => 'No expiry']);

    $this->actingAs($this->user)
        ->get(route('today'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('today.alerts', 2)
            ->where('today.alerts.0.title', 'Old ID has expired')
            ->where('today.alerts.0.severity', 'danger')
            ->where('today.alerts.1.title', 'Passport expires in 10 days')
            ->where('today.alerts.1.severity', 'warning'),
        );

    $this->user->update(['document_reminders_enabled' => false]);

    $this->actingAs($this->user)
        ->get(route('today'))
        ->assertInertia(fn (Assert $page) => $page->has('today.alerts', 0));
});
