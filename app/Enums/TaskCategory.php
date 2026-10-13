<?php

namespace App\Enums;

enum TaskCategory: string
{
    case Personal = 'personal';
    case Social = 'social';
    case Family = 'family';
    case Health = 'health';
    case Sport = 'sport';
    case Travel = 'travel';
    case Home = 'home';
    case Documents = 'documents';
    case Leisure = 'leisure';
    case Other = 'other';
}
