<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\WorkoutType;
use App\Models\Concerns\BelongsToUser;
use Carbon\CarbonImmutable;
use Database\Factories\WorkoutFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $workout_date
 * @property WorkoutType $type
 * @property string $title
 * @property string|null $distance_km
 * @property int|null $duration_seconds
 * @property int|null $calories
 * @property int|null $rpe
 * @property string|null $notes
 */
class Workout extends Model
{
    /** @use HasFactory<WorkoutFactory> */
    use BelongsToUser, HasFactory;

    protected $fillable = [
        'workout_date',
        'type',
        'title',
        'distance_km',
        'duration_seconds',
        'calories',
        'rpe',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'workout_date' => DateOnly::class,
            'type' => WorkoutType::class,
            'distance_km' => 'decimal:2',
            'duration_seconds' => 'integer',
            'calories' => 'integer',
            'rpe' => 'integer',
        ];
    }
}
