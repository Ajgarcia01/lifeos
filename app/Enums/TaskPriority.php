<?php

namespace App\Enums;

enum TaskPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';

    /**
     * Sort weight: higher priorities come first.
     */
    public function weight(): int
    {
        return match ($this) {
            self::High => 3,
            self::Normal => 2,
            self::Low => 1,
        };
    }
}
