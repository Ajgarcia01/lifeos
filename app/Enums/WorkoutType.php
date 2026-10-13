<?php

namespace App\Enums;

enum WorkoutType: string
{
    case Running = 'running';
    case Strength = 'strength';
    case Cycling = 'cycling';
    case Walking = 'walking';
    case Swimming = 'swimming';
    case Mobility = 'mobility';
    case Other = 'other';

    /**
     * Whether a distance makes sense for this kind of workout.
     */
    public function tracksDistance(): bool
    {
        return in_array($this, [self::Running, self::Cycling, self::Walking, self::Swimming, self::Other], true);
    }

    /**
     * @return list<string>
     */
    public static function withDistance(): array
    {
        return array_values(array_map(
            fn (self $type) => $type->value,
            array_filter(self::cases(), fn (self $type) => $type->tracksDistance()),
        ));
    }
}
