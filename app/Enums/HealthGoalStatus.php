<?php

namespace App\Enums;

enum HealthGoalStatus: string
{
    case Active = 'active';
    case Achieved = 'achieved';
    case Abandoned = 'abandoned';
}
