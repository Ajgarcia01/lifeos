<?php

namespace App\Enums;

enum EventCategory: string
{
    case Social = 'social';
    case Family = 'family';
    case Sport = 'sport';
    case Health = 'health';
    case Travel = 'travel';
    case Leisure = 'leisure';
    case Personal = 'personal';
    case Appointment = 'appointment';
    case Other = 'other';
}
