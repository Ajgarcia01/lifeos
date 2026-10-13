<?php

namespace App\Http\Controllers;

use App\Actions\Tasks\CompleteTask;
use App\Actions\Tasks\ReopenTask;
use App\Http\Requests\PersonalTaskRequest;
use App\Http\Resources\PersonalTaskResource;
use App\Models\PersonalTask;
use App\Support\TaskFormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PersonalTaskController extends Controller
{
    private const FILTERS = ['pending', 'today', 'upcoming', 'someday', 'completed'];

    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = $user->localToday()->toDateString();
        $filter = in_array($request->query('filter'), self::FILTERS, true) ? $request->query('filter') : 'pending';

        $query = $user->tasks()->with('related');

        match ($filter) {
            'today' => $query->pending()->whereNotNull('due_date')->where('due_date', '<=', $today)->inDueOrder(),
            'upcoming' => $query->pending()->where('due_date', '>', $today)->inDueOrder(),
            'someday' => $query->pending()->whereNull('due_date')->latest('id'),
            'completed' => $query->completed()->latest('completed_at'),
            default => $query->pending()->inDueOrder(),
        };

        return Inertia::render('tasks/Index', [
            'filter' => $filter,
            'today' => $today,
            'tasks' => PersonalTaskResource::collection($query->limit(200)->get())->resolve(),
            'counts' => [
                'pending' => $user->tasks()->pending()->count(),
                'today' => $user->tasks()->pending()->whereNotNull('due_date')->where('due_date', '<=', $today)->count(),
            ],
            'options' => TaskFormOptions::for($user),
        ]);
    }

    public function store(PersonalTaskRequest $request): RedirectResponse
    {
        $request->user()->tasks()->create($request->taskAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task added.')]);

        return back();
    }

    public function update(PersonalTaskRequest $request, PersonalTask $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        $task->update($request->taskAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task updated.')]);

        return back();
    }

    public function destroy(PersonalTask $task): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $task->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task deleted.')]);

        return back();
    }

    public function complete(PersonalTask $task, CompleteTask $completeTask): RedirectResponse
    {
        Gate::authorize('update', $task);

        $completeTask->handle($task);

        return back();
    }

    public function reopen(PersonalTask $task, ReopenTask $reopenTask): RedirectResponse
    {
        Gate::authorize('update', $task);

        $reopenTask->handle($task);

        return back();
    }
}
