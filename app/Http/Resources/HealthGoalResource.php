<?php

namespace App\Http\Resources;

use App\Models\HealthGoal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin HealthGoal
 */
class HealthGoalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'target_value' => $this->target_value !== null ? (float) $this->target_value : null,
            'current_value' => $this->current_value !== null ? (float) $this->current_value : null,
            'unit' => $this->unit,
            'target_date' => $this->target_date?->toDateString(),
            'progress' => $this->progressPercent(),
        ];
    }
}
