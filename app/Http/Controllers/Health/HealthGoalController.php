<?php

namespace App\Http\Controllers\Health;

use App\Http\Controllers\Controller;
use App\Http\Requests\Health\HealthGoalRequest;
use App\Models\HealthGoal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class HealthGoalController extends Controller
{
    public function store(HealthGoalRequest $request): RedirectResponse
    {
        $request->user()->healthGoals()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Goal saved.')]);

        return back();
    }

    public function update(HealthGoalRequest $request, HealthGoal $goal): RedirectResponse
    {
        Gate::authorize('update', $goal);

        $goal->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Goal updated.')]);

        return back();
    }

    public function destroy(HealthGoal $goal): RedirectResponse
    {
        Gate::authorize('delete', $goal);

        $goal->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Goal deleted.')]);

        return back();
    }
}
