<?php

namespace App\Http\Resources;

use App\Models\PersonalTask;
use App\Support\TaskRelations;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PersonalTask
 */
class PersonalTaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $related = $this->related_type ? $this->related : null;
        $relatedLabel = TaskRelations::label($related);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'due_date' => $this->due_date?->toDateString(),
            'due_time' => $this->due_time ? substr($this->due_time, 0, 5) : null,
            'priority' => $this->priority->value,
            'category' => $this->category->value,
            'completed' => $this->isCompleted(),
            'completed_at' => $this->completed_at?->toIso8601ZuluString(),
            'overdue' => $this->isOverdue($request->user()->localNow()),
            'related' => $related && $relatedLabel !== null ? [
                'type' => $this->related_type,
                'id' => $related->getKey(),
                'label' => $relatedLabel,
            ] : null,
        ];
    }
}
