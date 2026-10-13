<?php

namespace App\Http\Controllers\Health;

use App\Http\Controllers\Controller;
use App\Http\Resources\HealthGoalResource;
use App\Http\Resources\WorkoutResource;
use App\Services\Health\HealthSummary;
use App\Support\HealthFormOptions;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HealthController extends Controller
{
    public function __invoke(Request $request, HealthSummary $summary): Response
    {
        $user = $request->user();

        $goals = $user->healthGoals()
            ->orderByRaw("case status when 'active' then 0 when 'achieved' then 1 else 2 end")
            ->orderByRaw('target_date is null')
            ->orderBy('target_date')
            ->get();

        $recentWorkouts = $user->workouts()->latest('workout_date')->latest('id')->limit(8)->get();

        return Inertia::render('health/Index', [
            'today' => $user->localToday()->toDateString(),
            'week' => $summary->week($user),
            'habits' => $summary->habitsWeek($user),
            'inactiveHabits' => $user->habits()->where('active', false)->orderBy('name')->get(['id', 'name', 'description', 'frequency', 'target_per_week'])
                ->map(fn ($habit) => [
                    'id' => $habit->id,
                    'name' => $habit->name,
                    'description' => $habit->description,
                    'frequency' => $habit->frequency->value,
                    'target_per_week' => $habit->target_per_week,
                ]),
            'goals' => HealthGoalResource::collection($goals)->resolve(),
            'workouts' => WorkoutResource::collection($recentWorkouts)->resolve(),
            'options' => HealthFormOptions::all(),
        ]);
    }
}
