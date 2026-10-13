<?php

namespace App\Http\Controllers\Trips;

use App\Enums\TripItemType;
use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Trips\TripRequest;
use App\Http\Resources\PersonalTaskResource;
use App\Http\Resources\TripItemResource;
use App\Http\Resources\TripResource;
use App\Models\Trip;
use App\Support\TaskFormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TripController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = $user->localToday()->toDateString();

        $trips = $user->trips()->withCount('items')->orderBy('starts_on')->get();
        $grouped = $trips->groupBy(fn (Trip $trip) => $trip->phase($today));

        return Inertia::render('trips/Index', [
            'today' => $today,
            'current' => TripResource::collection(
                $grouped->get('ongoing', collect())->merge($grouped->get('upcoming', collect()))
            )->resolve(),
            'past' => TripResource::collection(
                $grouped->get('past', collect())->sortByDesc(fn (Trip $trip) => $trip->starts_on)->values()
            )->resolve(),
            'cancelled' => TripResource::collection($grouped->get('cancelled', collect()))->resolve(),
            'statuses' => array_column(TripStatus::cases(), 'value'),
        ]);
    }

    public function show(Request $request, Trip $trip): Response
    {
        Gate::authorize('view', $trip);

        $items = $trip->items()
            ->orderByRaw('starts_at is null')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();

        $tasks = $trip->relatedTasks()
            ->where('user_id', $trip->user_id)
            ->with('related')
            ->orderByRaw('completed_at is not null')
            ->inDueOrder()
            ->get();

        return Inertia::render('trips/Show', [
            'today' => $request->user()->localToday()->toDateString(),
            'trip' => TripResource::make($trip)->resolve(),
            'items' => TripItemResource::collection($items)->resolve(),
            'tasks' => PersonalTaskResource::collection($tasks)->resolve(),
            'itemTypes' => array_column(TripItemType::cases(), 'value'),
            'statuses' => array_column(TripStatus::cases(), 'value'),
            'taskOptions' => TaskFormOptions::for($request->user()),
        ]);
    }

    public function store(TripRequest $request): RedirectResponse
    {
        $trip = $request->user()->trips()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Trip created.')]);

        return to_route('trips.show', $trip);
    }

    public function update(TripRequest $request, Trip $trip): RedirectResponse
    {
        Gate::authorize('update', $trip);

        $trip->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Trip updated.')]);

        return back();
    }

    public function destroy(Trip $trip): RedirectResponse
    {
        Gate::authorize('delete', $trip);

        $trip->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Trip deleted.')]);

        return to_route('trips.index');
    }
}
