<?php

namespace App\Models;

use App\Enums\EventCategory;
use App\Enums\EventSource;
use App\Models\Concerns\BelongsToUser;
use Carbon\CarbonImmutable;
use Database\Factories\PersonalEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $google_account_id
 * @property string $title
 * @property string|null $description
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property bool $all_day
 * @property string|null $location
 * @property EventCategory $category
 * @property EventSource $source
 * @property string|null $calendar_id
 * @property string|null $external_id
 * @property array<string, mixed>|null $metadata
 */
class PersonalEvent extends Model
{
    /** @use HasFactory<PersonalEventFactory> */
    use BelongsToUser, HasFactory;

    protected $fillable = [
        'title',
        'description',
        'starts_at',
        'ends_at',
        'all_day',
        'location',
        'category',
    ];

    protected $attributes = [
        'all_day' => false,
        'category' => 'personal',
        'source' => 'local',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'all_day' => 'boolean',
            'category' => EventCategory::class,
            'source' => EventSource::class,
            'metadata' => 'array',
        ];
    }

    public function isEditable(): bool
    {
        return $this->source === EventSource::Local;
    }

    /**
     * First local day the event covers.
     */
    public function localStartDate(string $timezone): string
    {
        return $this->all_day
            ? $this->starts_at->toDateString()
            : $this->starts_at->setTimezone($timezone)->toDateString();
    }

    /**
     * Last local day the event covers (inclusive).
     */
    public function localEndDate(string $timezone): string
    {
        if ($this->ends_at === null) {
            return $this->localStartDate($timezone);
        }

        if ($this->all_day) {
            return $this->ends_at->toDateString();
        }

        $end = $this->ends_at->setTimezone($timezone);

        // An event ending exactly at midnight does not occupy the next day.
        if ($end->format('H:i:s') === '00:00:00' && $end->greaterThan($this->starts_at)) {
            $end = $end->subSecond();
        }

        return $end->toDateString();
    }

    /**
     * Events overlapping the local date range [from, to] (inclusive Y-m-d dates).
     *
     * @param  Builder<PersonalEvent>  $query
     */
    public function scopeOverlappingLocalDates(Builder $query, string $from, string $to, string $timezone): void
    {
        $fromUtc = CarbonImmutable::parse($from, $timezone)->startOfDay()->utc();
        $toUtc = CarbonImmutable::parse($to, $timezone)->endOfDay()->utc();

        $query->where(function (Builder $query) use ($from, $to, $fromUtc, $toUtc) {
            $query->where(function (Builder $timed) use ($fromUtc, $toUtc) {
                $timed->where('all_day', false)
                    ->where('starts_at', '<=', $toUtc)
                    ->where(function (Builder $end) use ($fromUtc) {
                        $end->where('ends_at', '>', $fromUtc)
                            ->orWhere(fn (Builder $q) => $q->whereNull('ends_at')->where('starts_at', '>=', $fromUtc));
                    });
            })->orWhere(function (Builder $allDay) use ($from, $to) {
                $allDay->where('all_day', true)
                    ->where('starts_at', '<=', $to.' 23:59:59')
                    ->where(function (Builder $end) use ($from) {
                        $end->where('ends_at', '>=', $from.' 00:00:00')
                            ->orWhere(fn (Builder $q) => $q->whereNull('ends_at')->where('starts_at', '>=', $from.' 00:00:00'));
                    });
            });
        });
    }

    /**
     * Sort key for chronological ordering inside a local day: all-day first.
     */
    public function sortKey(string $timezone): string
    {
        return $this->all_day
            ? $this->starts_at->toDateString().' 00:00:00 0'
            : $this->starts_at->setTimezone($timezone)->format('Y-m-d H:i:s').' 1';
    }
}
