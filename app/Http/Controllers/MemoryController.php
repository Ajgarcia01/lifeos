<?php

namespace App\Http\Controllers;

use App\Actions\Memories\SyncMemoryTags;
use App\Http\Requests\MemoryRequest;
use App\Http\Resources\MemoryResource;
use App\Models\Memory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MemoryController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $tag = (string) $request->query('tag', '');

        $memories = $user->memories()
            ->with('tags')
            ->when($search !== '', fn (Builder $query) => $query->search($search))
            ->when($tag !== '', fn (Builder $query) => $query->whereHas('tags', fn (Builder $tags) => $tags->where('slug', $tag)))
            ->orderByRaw('coalesce(happened_on, date(created_at)) desc')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('memory/Index', [
            'filters' => ['q' => $search, 'tag' => $tag],
            'memories' => MemoryResource::collection($memories->getCollection())->resolve(),
            'pagination' => [
                'current_page' => $memories->currentPage(),
                'last_page' => $memories->lastPage(),
                'total' => $memories->total(),
            ],
            'tags' => $user->tags()->withCount('memories')->orderBy('name')->get()
                ->map(fn ($tag) => ['name' => $tag->name, 'slug' => $tag->slug, 'count' => $tag->memories_count]),
            'categories' => $user->memories()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function store(MemoryRequest $request, SyncMemoryTags $syncTags): RedirectResponse
    {
        DB::transaction(function () use ($request, $syncTags) {
            $memory = $request->user()->memories()->create($request->memoryAttributes());
            $syncTags->handle($memory, $request->tagNames());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved to memory.')]);

        return back();
    }

    public function update(MemoryRequest $request, Memory $memory, SyncMemoryTags $syncTags): RedirectResponse
    {
        Gate::authorize('update', $memory);

        DB::transaction(function () use ($request, $memory, $syncTags) {
            $memory->update($request->memoryAttributes());
            $syncTags->handle($memory, $request->tagNames());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Memory updated.')]);

        return back();
    }

    public function destroy(Memory $memory, SyncMemoryTags $syncTags): RedirectResponse
    {
        Gate::authorize('delete', $memory);

        DB::transaction(function () use ($memory, $syncTags) {
            $syncTags->handle($memory, []);
            $memory->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Memory deleted.')]);

        return back();
    }
}
