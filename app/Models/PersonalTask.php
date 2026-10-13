<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\TaskCategory;
use App\Enums\TaskPriority;
use App\Models\Concerns\BelongsToUser;
use Carbon\CarbonImmutable;
use Database\Factories\PersonalTaskFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string|null $description
 * @property CarbonImmutable|null $due_date
 * @property string|null $due_time
 * @property TaskPriority $priority
 * @property TaskCategory $category
 * @property CarbonImmutable|null $completed_at
 * @property string|null $related_type
 * @property int|null $related_id
 * @property-read Model|null $related
 */
class PersonalTask extends Model
{
    /** @use HasFactory<PersonalTaskFactory> */
    use BelongsToUser, HasFactory;

    protected $fillable = [
        'title',
        'description',
        'due_date',
        'due_time',
        'priority',
        'category',
        'related_type',
        'related_id',
    ];

    protected $attributes = [
        'priority' => 'normal',
        'category' => 'personal',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => DateOnly::class,
            'completed_at' => 'immutable_datetime',
            'priority' => TaskPriority::class,
            'category' => TaskCategory::class,
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * Overdue in the user's timezone: due before today, or due earlier today at a time that has passed.
     */
    public function isOverdue(CarbonImmutable $localNow): bool
    {
        if ($this->isCompleted() || $this->due_date === null) {
            return false;
        }

        $today = $localNow->toDateString();
        $due = $this->due_date->toDateString();

        if ($due !== $today) {
            return $due < $today;
        }

        return $this->due_time !== null && substr($this->due_time, 0, 5) < $localNow->format('H:i');
    }

    /**
     * @param  Builder<PersonalTask>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('completed_at');
    }

    /**
     * @param  Builder<PersonalTask>  $query
     */
    public function scopeCompleted(Builder $query): void
    {
        $query->whereNotNull('completed_at');
    }

    /**
     * Undated tasks last, then by due date/time, then by priority.
     *
     * @param  Builder<PersonalTask>  $query
     */
    public function scopeInDueOrder(Builder $query): void
    {
        $query->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderByRaw('due_time is null')
            ->orderBy('due_time')
            ->orderByRaw("case priority when 'high' then 0 when 'normal' then 1 else 2 end")
            ->orderBy('id');
    }
}
