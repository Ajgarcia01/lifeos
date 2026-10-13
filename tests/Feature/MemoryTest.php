<?php

use App\Models\Memory;
use App\Models\Tag;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->create();
});

function memoryPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Casa Lucio',
        'content' => 'Ask for the huevos rotos without too much salt.',
        'category' => 'Food',
        'happened_on' => '2026-09-12',
        'tags' => ['restaurants', 'Madrid'],
    ], $overrides);
}

test('a memory can be saved with tags', function () {
    $this->actingAs($this->user)
        ->post(route('memory.store'), memoryPayload())
        ->assertSessionHasNoErrors();

    $memory = Memory::sole();

    expect($memory->tags->pluck('slug')->all())->toBe(['madrid', 'restaurants'])
        ->and(Tag::where('user_id', $this->user->id)->count())->toBe(2);
});

test('content is required', function () {
    $this->actingAs($this->user)
        ->post(route('memory.store'), memoryPayload(['content' => '']))
        ->assertSessionHasErrors('content');
});

test('tags are unique per user and shared between memories', function () {
    $this->actingAs($this->user)->post(route('memory.store'), memoryPayload(['tags' => ['Café', 'cafe']]));
    $this->actingAs($this->user)->post(route('memory.store'), memoryPayload(['tags' => ['CAFÉ']]));

    $other = User::factory()->create();
    $this->actingAs($other)->post(route('memory.store'), memoryPayload(['tags' => ['café']]));

    expect(Tag::where('user_id', $this->user->id)->count())->toBe(1)
        ->and(Tag::where('user_id', $other->id)->count())->toBe(1);
});

test('unused tags are removed when memories change', function () {
    $this->actingAs($this->user)->post(route('memory.store'), memoryPayload(['tags' => ['travel']]));
    $memory = Memory::sole();

    $this->actingAs($this->user)->put(route('memory.update', $memory), memoryPayload(['tags' => ['food']]));

    expect(Tag::pluck('slug')->all())->toBe(['food']);

    $this->actingAs($this->user)->delete(route('memory.destroy', $memory));

    expect(Tag::count())->toBe(0);
});

test('search only returns the user own memories and treats wildcards literally', function () {
    Memory::factory()->for($this->user)->create(['content' => 'Zara jeans: size 42 fits well']);
    Memory::factory()->for($this->user)->create(['content' => 'Hotel in Porto had 100% great views']);
    Memory::factory()->for($this->user)->create(['content' => 'Nothing relevant']);
    Memory::factory()->create(['content' => 'Zara secret of another user']);

    $search = fn (string $q) => collect(
        $this->actingAs($this->user)->get(route('memory.index', ['q' => $q]))->inertiaProps('memories')
    )->pluck('content')->all();

    expect($search('zara'))->toBe(['Zara jeans: size 42 fits well'])
        ->and($search('100%'))->toBe(['Hotel in Porto had 100% great views'])
        ->and($search('%'))->toBe(['Hotel in Porto had 100% great views'])
        ->and($search('_'))->toBe([]);
});

test('memories can be filtered by tag', function () {
    $this->actingAs($this->user)->post(route('memory.store'), memoryPayload(['content' => 'A', 'tags' => ['hotels']]));
    $this->actingAs($this->user)->post(route('memory.store'), memoryPayload(['content' => 'B', 'tags' => ['food']]));

    $this->actingAs($this->user)
        ->get(route('memory.index', ['tag' => 'hotels']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('memory/Index')
            ->has('memories', 1)
            ->where('memories.0.content', 'A')
            ->has('tags', 2),
        );
});

test('memories of other users cannot be changed', function () {
    $memory = Memory::factory()->create();

    $this->actingAs($this->user)->put(route('memory.update', $memory), memoryPayload())->assertNotFound();
    $this->actingAs($this->user)->delete(route('memory.destroy', $memory))->assertNotFound();
});
