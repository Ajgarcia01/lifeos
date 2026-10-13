<?php

namespace App\Http\Controllers;

use App\Http\Requests\PersonRequest;
use App\Http\Resources\PersonalTaskResource;
use App\Http\Resources\PersonResource;
use App\Models\Person;
use App\Support\TaskFormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PersonController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = $user->localToday();

        $people = $user->people()->orderBy('name')->get();

        $upcomingBirthdays = $people
            ->filter(fn (Person $person) => $person->hasBirthday())
            ->sortBy(fn (Person $person) => $person->nextBirthday($today)?->toDateString())
            ->take(5)
            ->values();

        return Inertia::render('life/Index', [
            'today' => $today->toDateString(),
            'people' => PersonResource::collection($people)->resolve(),
            'upcomingBirthdays' => PersonResource::collection($upcomingBirthdays)->resolve(),
        ]);
    }

    public function show(Request $request, Person $person): Response
    {
        Gate::authorize('view', $person);

        $tasks = $person->relatedTasks()->where('user_id', $person->user_id)->with('related')->orderByRaw('completed_at is not null')->inDueOrder()->get();

        return Inertia::render('life/Show', [
            'today' => $request->user()->localToday()->toDateString(),
            'person' => PersonResource::make($person)->resolve(),
            'tasks' => PersonalTaskResource::collection($tasks)->resolve(),
            'taskOptions' => TaskFormOptions::for($request->user()),
        ]);
    }

    public function store(PersonRequest $request): RedirectResponse
    {
        $person = $request->user()->people()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Person added.')]);

        return to_route('people.show', $person);
    }

    public function update(PersonRequest $request, Person $person): RedirectResponse
    {
        Gate::authorize('update', $person);

        $person->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);

        return back();
    }

    public function destroy(Person $person): RedirectResponse
    {
        Gate::authorize('delete', $person);

        $person->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Person removed.')]);

        return to_route('people.index');
    }
}
