<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Contracts\RelatableToTask;
use App\Enums\TripStatus;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasRelatedTasks;
use Carbon\CarbonImmutable;
use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $destination
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property string|null $description
 * @property TripStatus $status
 */
class Trip extends Model implements RelatableToTask
{
    /** @use HasFactory<TripFactory> */
    use BelongsToUser, HasFactory, HasRelatedTasks;

    protected $fillable = [
        'name',
        'destination',
        'starts_on',
        'ends_on',
        'description',
        'status',
    ];

    protected $attributes = [
        'status' => 'planned',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => DateOnly::class,
            'ends_on' => DateOnly::class,
            'status' => TripStatus::class,
        ];
    }

    /**
     * @return HasMany<TripItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TripItem::class);
    }

    public function relationLabel(): string
    {
        return $this->name;
    }

    /**
     * Where the trip sits relative to the user's local today: upcoming, ongoing or past.
     */
    public function phase(string $today): string
    {
        return match (true) {
            $this->status === TripStatus::Cancelled => 'cancelled',
            $this->starts_on->toDateString() > $today => 'upcoming',
            $this->ends_on->toDateString() < $today => 'past',
            default => 'ongoing',
        };
    }

    public function durationInDays(): int
    {
        return (int) $this->starts_on->diffInDays($this->ends_on) + 1;
    }

    /**
     * @param  Builder<Trip>  $query
     */
    public function scopeNotCancelled(Builder $query): void
    {
        $query->where('status', '!=', TripStatus::Cancelled->value);
    }
}
