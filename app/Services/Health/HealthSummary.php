<?php

namespace App\Services\Health;

use App\Enums\HealthGoalStatus;
use App\Models\Habit;
use App\Models\HealthGoal;
use App\Models\User;
use App\Models\Workout;
use Carbon\CarbonImmutable;

/**
 * Light weekly overview of training and habits. Weeks follow the user's
 * timezone and preferred first day of the week. No medical analytics.
 */
class HealthSummary
{
    /**
     * @return array<string, mixed>
     */
    public function week(User $user, ?CarbonImmutable $date = null): array
    {
        $start = $user->localStartOfWeek($date);
        $end = $start->addDays(6);

        $workouts = $user->workouts()
            ->whereBetween('workout_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        return [
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'sessions' => $workouts->count(),
            'target' => $user->weekly_workout_target,
            'distance_km' => round((float) $workouts->sum(fn (Workout $workout) => (float) $workout->distance_km), 2),
            'duration_seconds' => (int) $workouts->sum('duration_seconds'),
            'by_type' => $workouts->countBy(fn (Workout $workout) => $workout->type->value)->all(),
        ];
    }

    /**
     * Active habits with their completion state for each day of the current week.
     *
     * @return array<int, array<string, mixed>>
     */
    public function habitsWeek(User $user, ?CarbonImmutable $date = null): array
    {
        $start = $user->localStartOfWeek($date);
        $days = collect(range(0, 6))->map(fn (int $offset) => $start->addDays($offset)->toDateString());
        $today = $user->localToday()->toDateString();

        $habits = $user->habits()
            ->where('active', true)
            ->with(['logs' => fn ($query) => $query->whereBetween('log_date', [$days->first(), $days->last()])])
            ->orderBy('name')
            ->get();

        return $habits->map(function (Habit $habit) use ($days, $today) {
            $done = $habit->logs->map(fn ($log) => $log->log_date->toDateString())->all();

            return [
                'id' => $habit->id,
                'name' => $habit->name,
                'description' => $habit->description,
                'frequency' => $habit->frequency->value,
                'target_per_week' => $habit->target_per_week,
                'weekly_target' => $habit->weeklyTarget(),
                'completed_this_week' => count($done),
                'done_today' => in_array($today, $done, true),
                'days' => $days->map(fn (string $day) => [
                    'date' => $day,
                    'done' => in_array($day, $done, true),
                    'future' => $day > $today,
                ])->all(),
            ];
        })->values()->all();
    }

    /**
     * The nearest active goal with a date (races first on the same day).
     */
    public function nextGoal(User $user): ?HealthGoal
    {
        return $user->healthGoals()
            ->where('status', HealthGoalStatus::Active->value)
            ->whereNotNull('target_date')
            ->where('target_date', '>=', $user->localToday()->toDateString())
            ->orderBy('target_date')
            ->orderByRaw("case type when 'race' then 0 else 1 end")
            ->first();
    }
}
