<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\BelongsToUser;
use Carbon\CarbonImmutable;
use Database\Factories\MemoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $title
 * @property string $content
 * @property string|null $category
 * @property CarbonImmutable|null $happened_on
 * @property array<string, mixed>|null $metadata
 */
class Memory extends Model
{
    /** @use HasFactory<MemoryFactory> */
    use BelongsToUser, HasFactory;

    protected $fillable = [
        'title',
        'content',
        'category',
        'happened_on',
    ];

    protected function casts(): array
    {
        return [
            'happened_on' => DateOnly::class,
            'metadata' => 'array',
        ];
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('name');
    }

    /**
     * Plain text search on title, content and category. LIKE wildcards in
     * the user's input are treated literally.
     *
     * @param  Builder<Memory>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        // "!" as escape character behaves the same on MySQL/MariaDB and SQLite.
        $escaped = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $query->where(function (Builder $query) use ($escaped) {
            $query->whereRaw("title like ? escape '!'", [$escaped])
                ->orWhereRaw("content like ? escape '!'", [$escaped])
                ->orWhereRaw("category like ? escape '!'", [$escaped]);
        });
    }
}
