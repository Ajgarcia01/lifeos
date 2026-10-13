<?php

namespace App\Http\Controllers\Health;

use App\Http\Controllers\Controller;
use App\Http\Requests\Health\WorkoutRequest;
use App\Http\Resources\WorkoutResource;
use App\Models\Workout;
use App\Support\HealthFormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkoutController extends Controller
{
    public function index(Request $request): Response
    {
        $workouts = $request->user()->workouts()
            ->latest('workout_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('health/Workouts', [
            'today' => $request->user()->localToday()->toDateString(),
            'workouts' => WorkoutResource::collection($workouts->getCollection())->resolve(),
            'pagination' => [
                'current_page' => $workouts->currentPage(),
                'last_page' => $workouts->lastPage(),
                'total' => $workouts->total(),
            ],
            'options' => HealthFormOptions::all(),
        ]);
    }

    public function store(WorkoutRequest $request): RedirectResponse
    {
        $request->user()->workouts()->create($request->workoutAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workout saved.')]);

        return back();
    }

    public function update(WorkoutRequest $request, Workout $workout): RedirectResponse
    {
        Gate::authorize('update', $workout);

        $workout->update($request->workoutAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workout updated.')]);

        return back();
    }

    public function destroy(Workout $workout): RedirectResponse
    {
        Gate::authorize('delete', $workout);

        $workout->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workout deleted.')]);

        return back();
    }
}
