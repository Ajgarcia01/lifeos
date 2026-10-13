<?php

namespace App\Enums;

enum TripStatus: string
{
    case Planned = 'planned';
    case Booked = 'booked';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
