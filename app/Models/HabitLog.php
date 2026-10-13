<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\BelongsToUser;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $habit_id
 * @property int $user_id
 * @property CarbonImmutable $log_date
 * @property bool $completed
 * @property string|null $value
 * @property string|null $notes
 */
class HabitLog extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'log_date',
        'completed',
        'value',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => DateOnly::class,
            'completed' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Habit, $this>
     */
    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }
}
