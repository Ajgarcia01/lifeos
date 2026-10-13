<?php

namespace App\Http\Controllers;

use App\Http\Requests\PersonalEventRequest;
use App\Models\PersonalEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class PersonalEventController extends Controller
{
    public function store(PersonalEventRequest $request): RedirectResponse
    {
        $request->user()->events()->create($request->eventAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Event created.')]);

        return back();
    }

    public function update(PersonalEventRequest $request, PersonalEvent $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $event->update($request->eventAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Event updated.')]);

        return back();
    }

    public function destroy(PersonalEvent $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $event->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Event deleted.')]);

        return back();
    }
}
