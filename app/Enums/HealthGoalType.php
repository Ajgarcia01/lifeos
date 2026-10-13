<?php

namespace App\Enums;

enum HealthGoalType: string
{
    case Running = 'running';
    case Strength = 'strength';
    case Habit = 'habit';
    case Race = 'race';
    case Health = 'health';
    case Other = 'other';
}
