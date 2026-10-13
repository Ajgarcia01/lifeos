<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Http\Requests\Trips\TripItemRequest;
use App\Models\Trip;
use App\Models\TripItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Items are always reached through their trip (scoped route bindings), and
 * authorization is checked on that trip.
 */
class TripItemController extends Controller
{
    public function store(TripItemRequest $request, Trip $trip): RedirectResponse
    {
        Gate::authorize('update', $trip);

        $trip->items()->create($request->itemAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Added to the trip.')]);

        return back();
    }

    public function update(TripItemRequest $request, Trip $trip, TripItem $item): RedirectResponse
    {
        Gate::authorize('update', $trip);

        $item->update($request->itemAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Item updated.')]);

        return back();
    }

    public function destroy(Trip $trip, TripItem $item): RedirectResponse
    {
        Gate::authorize('update', $trip);

        $item->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Item deleted.')]);

        return back();
    }
}
