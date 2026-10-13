<?php

namespace App\Enums;

/**
 * How dates are displayed to the user. Values are the PHP date format.
 */
enum DateFormat: string
{
    case DayMonthYear = 'd/m/Y';
    case MonthDayYear = 'm/d/Y';
    case Iso = 'Y-m-d';
}
