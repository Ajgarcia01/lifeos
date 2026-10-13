<?php

namespace App\Models;

use App\Enums\TripItemType;
use Carbon\CarbonImmutable;
use Database\Factories\TripItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A reservation or plan inside a trip. Times are floating local times at
 * the destination and are never converted between timezones.
 *
 * @property int $id
 * @property int $trip_id
 * @property TripItemType $type
 * @property string $title
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property string|null $location
 * @property string|null $booking_reference
 * @property string|null $url
 * @property string|null $notes
 * @property array<string, mixed>|null $metadata
 * @property-read Trip $trip
 */
class TripItem extends Model
{
    /** @use HasFactory<TripItemFactory> */
    use HasFactory;

    protected $fillable = [
        'type',
        'title',
        'starts_at',
        'ends_at',
        'location',
        'booking_reference',
        'url',
        'notes',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'type' => TripItemType::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'metadata' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Trip, $this>
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
