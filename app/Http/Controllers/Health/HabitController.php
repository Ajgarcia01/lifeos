<?php

namespace App\Http\Controllers\Health;

use App\Actions\Habits\ToggleHabitLog;
use App\Http\Controllers\Controller;
use App\Http\Requests\Health\HabitRequest;
use App\Models\Habit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class HabitController extends Controller
{
    public function store(HabitRequest $request): RedirectResponse
    {
        $request->user()->habits()->create($request->habitAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Habit created.')]);

        return back();
    }

    public function update(HabitRequest $request, Habit $habit): RedirectResponse
    {
        Gate::authorize('update', $habit);

        $habit->update($request->habitAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Habit updated.')]);

        return back();
    }

    public function destroy(Habit $habit): RedirectResponse
    {
        Gate::authorize('delete', $habit);

        $habit->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Habit deleted.')]);

        return back();
    }

    /**
     * Mark the habit done (or not) for a day up to today in the user's timezone.
     */
    public function toggle(Request $request, Habit $habit, ToggleHabitLog $toggle): RedirectResponse
    {
        Gate::authorize('update', $habit);

        $today = $request->user()->localToday()->toDateString();

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
        ]);

        $toggle->handle($habit, $validated['date']);

        return back();
    }
}
