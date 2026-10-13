<?php

namespace App\Enums;

enum TripItemType: string
{
    case Flight = 'flight';
    case Train = 'train';
    case Bus = 'bus';
    case Hotel = 'hotel';
    case Restaurant = 'restaurant';
    case Activity = 'activity';
    case Ticket = 'ticket';
    case Transport = 'transport';
    case Other = 'other';
}
