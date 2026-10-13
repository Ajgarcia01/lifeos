<?php

namespace App\Actions;

use App\Models\PersonalDocument;
use App\Models\User;
use App\Services\Google\GoogleCalendarClient;
use Illuminate\Support\Facades\Storage;

/**
 * Permanently removes a user and everything that belongs to them, including
 * data outside the database: uploaded files and the Google authorization.
 */
class DeleteAccount
{
    public function __construct(private readonly GoogleCalendarClient $google) {}

    public function handle(User $user): void
    {
        if ($user->googleAccount !== null) {
            $this->google->revoke($user->googleAccount);
        }

        // Rows cascade through foreign keys; private files must be removed explicitly.
        Storage::disk(PersonalDocument::STORAGE_DISK)->deleteDirectory("documents/{$user->id}");

        $user->delete();
    }
}
