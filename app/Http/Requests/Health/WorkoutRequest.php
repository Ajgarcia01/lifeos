<?php

namespace App\Http\Requests\Health;

use App\Enums\UnitSystem;
use App\Enums\WorkoutType;
use App\Http\Requests\Concerns\AuthorizesRouteModel;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Distance arrives in the user's unit system and duration in minutes; both
 * are normalised by `workoutAttributes()`.
 */
class WorkoutRequest extends FormRequest
{
    use AuthorizesRouteModel;

    /**
     * Ownership is checked before validation (404 for other users' records).
     */
    public function authorize(): Response
    {
        return $this->authorizeRouteModel('workout');
    }

    private const KM_PER_MILE = 1.609344;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'workout_date' => ['required', 'date_format:Y-m-d'],
            'type' => ['required', Rule::enum(WorkoutType::class)],
            'title' => ['required', 'string', 'max:255'],
            'distance' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'duration_minutes' => ['nullable', 'numeric', 'min:0', 'max:1440'],
            'calories' => ['nullable', 'integer', 'min:0', 'max:20000'],
            'rpe' => ['nullable', 'integer', 'min:1', 'max:10'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function workoutAttributes(): array
    {
        $type = WorkoutType::from($this->validated('type'));
        $distance = $this->validated('distance');
        $minutes = $this->validated('duration_minutes');

        if ($distance !== null && $this->user()->units === UnitSystem::Imperial) {
            $distance = (float) $distance * self::KM_PER_MILE;
        }

        return [
            'workout_date' => $this->validated('workout_date'),
            'type' => $type,
            'title' => $this->validated('title'),
            // Distance is irrelevant for e.g. strength sessions.
            'distance_km' => $type->tracksDistance() && $distance !== null ? round((float) $distance, 2) : null,
            'duration_seconds' => $minutes !== null ? (int) round((float) $minutes * 60) : null,
            'calories' => $this->validated('calories'),
            'rpe' => $this->validated('rpe'),
            'notes' => $this->validated('notes'),
        ];
    }
}
