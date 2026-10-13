<?php

namespace App\Http\Controllers;

use App\Actions\Documents\DeleteDocument;
use App\Actions\Documents\SaveDocument;
use App\Enums\DocumentType;
use App\Http\Requests\PersonalDocumentRequest;
use App\Http\Resources\PersonalDocumentResource;
use App\Models\PersonalDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PersonalDocumentController extends Controller
{
    public function index(Request $request): Response
    {
        $documents = $request->user()->documents()
            ->orderByRaw('expires_on is null')
            ->orderBy('expires_on')
            ->orderBy('name')
            ->get();

        return Inertia::render('documents/Index', [
            'today' => $request->user()->localToday()->toDateString(),
            'documents' => PersonalDocumentResource::collection($documents)->resolve(),
            'types' => array_column(DocumentType::cases(), 'value'),
            'defaultReminderDays' => (int) config('lifeos.alerts.document_days'),
            'maxFileKb' => PersonalDocumentRequest::MAX_FILE_KB,
        ]);
    }

    public function store(PersonalDocumentRequest $request, SaveDocument $save): RedirectResponse
    {
        $save->handle($request->user(), null, $request->documentAttributes(), $request->file('file'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document saved.')]);

        return back();
    }

    public function update(PersonalDocumentRequest $request, PersonalDocument $document, SaveDocument $save): RedirectResponse
    {
        Gate::authorize('update', $document);

        $save->handle(
            $request->user(),
            $document,
            $request->documentAttributes(),
            $request->file('file'),
            $request->boolean('remove_file'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document updated.')]);

        return back();
    }

    public function destroy(PersonalDocument $document, DeleteDocument $delete): RedirectResponse
    {
        Gate::authorize('delete', $document);

        $delete->handle($document);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document deleted.')]);

        return back();
    }

    /**
     * Reveal the full identifier to its owner when they ask for it.
     */
    public function identifier(PersonalDocument $document): JsonResponse
    {
        Gate::authorize('view', $document);

        return response()
            ->json(['identifier' => $document->identifier])
            ->header('Cache-Control', 'private, no-store');
    }

    /**
     * Stream the private file to its owner only.
     */
    public function file(PersonalDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        $disk = Storage::disk(PersonalDocument::STORAGE_DISK);

        abort_unless($document->hasFile() && $disk->exists($document->file_path), 404);

        return $disk->response(
            $document->file_path,
            $document->file_original_name,
            [
                'Content-Type' => $document->file_mime ?? 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
        );
    }
}
