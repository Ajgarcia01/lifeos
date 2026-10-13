<?php

namespace App\Http\Resources;

use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Trip
 */
class TripResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $today = $request->user()->localToday()->toDateString();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'destination' => $this->destination,
            'starts_on' => $this->starts_on->toDateString(),
            'ends_on' => $this->ends_on->toDateString(),
            'description' => $this->description,
            'status' => $this->status->value,
            'phase' => $this->phase($today),
            'days' => $this->durationInDays(),
            'items_count' => $this->whenCounted('items'),
        ];
    }
}
