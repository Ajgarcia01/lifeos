<?php

namespace App\Actions\Documents;

use App\Models\PersonalDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Creates or updates a personal document and manages its optional private
 * file. Files live on the private disk under a random name; the original
 * name is kept only for downloads.
 */
class SaveDocument
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $user, ?PersonalDocument $document, array $attributes, ?UploadedFile $file = null, bool $removeFile = false): PersonalDocument
    {
        $document ??= new PersonalDocument;
        $document->fill($attributes);
        $document->user_id = $user->id;

        $previousPath = $document->file_path;
        $newPath = null;

        if ($file !== null) {
            $newPath = $file->storeAs(
                "documents/{$user->id}",
                Str::uuid().'.'.$file->extension(),
                PersonalDocument::STORAGE_DISK,
            );

            $document->forceFill([
                'file_path' => $newPath,
                'file_original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
                'file_mime' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        } elseif ($removeFile) {
            $document->forceFill([
                'file_path' => null,
                'file_original_name' => null,
                'file_mime' => null,
                'file_size' => null,
            ]);
        }

        try {
            $document->save();
        } catch (Throwable $exception) {
            // Never leave an unreferenced personal file behind.
            if (is_string($newPath)) {
                Storage::disk(PersonalDocument::STORAGE_DISK)->delete($newPath);
            }

            throw $exception;
        }

        if ($previousPath !== null && $previousPath !== $document->file_path) {
            Storage::disk(PersonalDocument::STORAGE_DISK)->delete($previousPath);
        }

        return $document;
    }
}
