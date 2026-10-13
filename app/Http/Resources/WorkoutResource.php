<?php

namespace App\Http\Resources;

use App\Models\Workout;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Workout
 */
class WorkoutResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'workout_date' => $this->workout_date->toDateString(),
            'type' => $this->type->value,
            'title' => $this->title,
            'distance_km' => $this->distance_km !== null ? (float) $this->distance_km : null,
            'duration_seconds' => $this->duration_seconds,
            'calories' => $this->calories,
            'rpe' => $this->rpe,
            'notes' => $this->notes,
        ];
    }
}
