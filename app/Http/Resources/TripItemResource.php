<?php

namespace App\Http\Resources;

use App\Models\TripItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TripItem
 */
class TripItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hasStartTime = $this->starts_at !== null && ($this->metadata['has_start_time'] ?? true);
        $hasEndTime = $this->ends_at !== null && ($this->metadata['has_end_time'] ?? true);

        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'title' => $this->title,
            'start_date' => $this->starts_at?->toDateString(),
            'start_time' => $hasStartTime ? $this->starts_at->format('H:i') : null,
            'end_date' => $this->ends_at?->toDateString(),
            'end_time' => $hasEndTime ? $this->ends_at->format('H:i') : null,
            'location' => $this->location,
            'booking_reference' => $this->booking_reference,
            'url' => $this->url,
            'notes' => $this->notes,
        ];
    }
}
