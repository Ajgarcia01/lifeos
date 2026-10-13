<?php

namespace App\Enums;

enum EventSource: string
{
    case Local = 'local';
    case Google = 'google';
}
