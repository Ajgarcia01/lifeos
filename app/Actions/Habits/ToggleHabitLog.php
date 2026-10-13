<?php

namespace App\Actions\Habits;

use App\Models\Habit;
use App\Models\HabitLog;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Marks a habit as done for a day, or undoes it. One log per habit per day;
 * concurrent double taps resolve to a single row thanks to the unique index.
 */
class ToggleHabitLog
{
    /**
     * @return bool Whether the habit is completed for the date after toggling.
     */
    public function handle(Habit $habit, string $date): bool
    {
        $existing = $habit->logs()->where('log_date', $date)->first();

        if ($existing !== null) {
            $existing->delete();

            return false;
        }

        try {
            $log = new HabitLog(['log_date' => $date, 'completed' => true]);
            $log->habit()->associate($habit);
            $log->user_id = $habit->user_id;
            $log->save();
        } catch (UniqueConstraintViolationException) {
            // A simultaneous request already logged this day.
        }

        return true;
    }
}
