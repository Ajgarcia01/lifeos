<?php

namespace App\Models;

use App\Enums\HabitFrequency;
use App\Models\Concerns\BelongsToUser;
use Database\Factories\HabitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string|null $description
 * @property HabitFrequency $frequency
 * @property int|null $target_per_week
 * @property bool $active
 */
class Habit extends Model
{
    /** @use HasFactory<HabitFactory> */
    use BelongsToUser, HasFactory;

    protected $fillable = [
        'name',
        'description',
        'frequency',
        'target_per_week',
        'active',
    ];

    protected $attributes = [
        'frequency' => 'daily',
        'active' => true,
    ];

    protected function casts(): array
    {
        return [
            'frequency' => HabitFrequency::class,
            'target_per_week' => 'integer',
            'active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<HabitLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(HabitLog::class);
    }

    /**
     * How many completions per week count as "on track".
     */
    public function weeklyTarget(): int
    {
        return $this->frequency === HabitFrequency::Daily ? 7 : max(1, $this->target_per_week ?? 1);
    }
}
