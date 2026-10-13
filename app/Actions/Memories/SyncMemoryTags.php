<?php

namespace App\Actions\Memories;

use App\Models\Memory;
use App\Models\Tag;
use Illuminate\Support\Str;

/**
 * Attaches tags by name, creating them in the memory owner's private tag
 * namespace. Names that slug to the same value ("Café", "cafe") share a tag.
 */
class SyncMemoryTags
{
    /**
     * @param  list<string>  $names
     */
    public function handle(Memory $memory, array $names): void
    {
        $ids = collect($names)
            ->map(fn (string $name) => Str::limit($name, 50, ''))
            // Transliteration can lengthen slugs ("ß" → "ss"); keep them within the column.
            ->map(fn (string $name) => ['name' => $name, 'slug' => Str::limit(Str::slug($name), 60, '')])
            ->filter(fn (array $tag) => $tag['slug'] !== '')
            ->unique('slug')
            ->map(fn (array $tag) => $memory->user->tags()->firstOrCreate(
                ['slug' => $tag['slug']],
                ['name' => $tag['name']],
            )->id)
            ->values()
            ->all();

        $memory->tags()->sync($ids);

        // Drop tags no memory uses any more.
        Tag::query()
            ->where('user_id', $memory->user_id)
            ->whereDoesntHave('memories')
            ->delete();
    }
}
