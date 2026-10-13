<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Contracts\RelatableToTask;
use App\Enums\HealthGoalStatus;
use App\Enums\HealthGoalType;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasRelatedTasks;
use Carbon\CarbonImmutable;
use Database\Factories\HealthGoalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string|null $description
 * @property HealthGoalType $type
 * @property string|null $target_value
 * @property string|null $current_value
 * @property string|null $unit
 * @property CarbonImmutable|null $target_date
 * @property HealthGoalStatus $status
 */
class HealthGoal extends Model implements RelatableToTask
{
    /** @use HasFactory<HealthGoalFactory> */
    use BelongsToUser, HasFactory, HasRelatedTasks;

    protected $fillable = [
        'title',
        'description',
        'type',
        'target_value',
        'current_value',
        'unit',
        'target_date',
        'status',
    ];

    protected $attributes = [
        'type' => 'other',
        'status' => 'active',
    ];

    protected function casts(): array
    {
        return [
            'type' => HealthGoalType::class,
            'status' => HealthGoalStatus::class,
            'target_value' => 'decimal:2',
            'current_value' => 'decimal:2',
            'target_date' => DateOnly::class,
        ];
    }

    public function relationLabel(): string
    {
        return $this->title;
    }

    /**
     * Progress between 0 and 100 when both values are known.
     */
    public function progressPercent(): ?int
    {
        if ($this->target_value === null || $this->current_value === null || (float) $this->target_value <= 0) {
            return null;
        }

        return (int) min(100, round(((float) $this->current_value / (float) $this->target_value) * 100));
    }

    /**
     * @param  Builder<HealthGoal>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', HealthGoalStatus::Active->value);
    }
}
