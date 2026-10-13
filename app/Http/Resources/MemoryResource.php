<?php

namespace App\Http\Resources;

use App\Models\Memory;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Memory
 */
class MemoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'content' => $this->content,
            'category' => $this->category,
            'happened_on' => $this->happened_on?->toDateString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'tags' => $this->tags->map(fn (Tag $tag) => ['name' => $tag->name, 'slug' => $tag->slug])->values()->all(),
        ];
    }
}
