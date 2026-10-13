<?php

namespace App\Http\Resources;

use App\Models\PersonalEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PersonalEvent
 */
class PersonalEventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $timezone = $request->user()->timezone;
        $localStart = $this->all_day ? $this->starts_at : $this->starts_at->setTimezone($timezone);
        $localEnd = $this->ends_at === null
            ? null
            : ($this->all_day ? $this->ends_at : $this->ends_at->setTimezone($timezone));

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'location' => $this->location,
            'category' => $this->category->value,
            'source' => $this->source->value,
            'editable' => $this->isEditable(),
            'all_day' => $this->all_day,
            // Timed events as UTC ISO instants; all-day events as plain dates.
            'starts_at' => $this->all_day ? $this->starts_at->toDateString() : $this->starts_at->toIso8601ZuluString(),
            'ends_at' => $this->ends_at === null ? null : ($this->all_day ? $this->ends_at->toDateString() : $this->ends_at->toIso8601ZuluString()),
            'start_date' => $this->localStartDate($timezone),
            'end_date' => $this->localEndDate($timezone),
            // Wall-clock values used to prefill the edit form.
            'form' => [
                'start_date' => $localStart->toDateString(),
                'start_time' => $this->all_day ? null : $localStart->format('H:i'),
                'end_date' => $localEnd?->toDateString(),
                'end_time' => $this->all_day ? null : $localEnd?->format('H:i'),
            ],
            'html_link' => $this->metadata['html_link'] ?? null,
        ];
    }
}
