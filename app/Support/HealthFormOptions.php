<?php

namespace App\Support;

use App\Enums\HealthGoalStatus;
use App\Enums\HealthGoalType;
use App\Enums\WorkoutType;

/**
 * Choices needed by the workout and goal forms.
 */
class HealthFormOptions
{
    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return [
            'workoutTypes' => array_column(WorkoutType::cases(), 'value'),
            'distanceTypes' => WorkoutType::withDistance(),
            'goalTypes' => array_column(HealthGoalType::cases(), 'value'),
            'goalStatuses' => array_column(HealthGoalStatus::cases(), 'value'),
        ];
    }
}
