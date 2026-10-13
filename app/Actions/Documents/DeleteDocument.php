<?php

namespace App\Actions\Documents;

use App\Models\PersonalDocument;
use Illuminate\Support\Facades\Storage;

class DeleteDocument
{
    public function handle(PersonalDocument $document): void
    {
        $path = $document->file_path;

        $document->delete();

        if ($path !== null) {
            Storage::disk(PersonalDocument::STORAGE_DISK)->delete($path);
        }
    }
}
