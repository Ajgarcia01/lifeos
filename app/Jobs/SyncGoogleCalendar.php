<?php

namespace App\Jobs;

use App\Models\GoogleAccount;
use App\Services\Google\GoogleCalendarSync;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Overlapping runs for the same account are prevented by the lock inside
 * GoogleCalendarSync, which also covers manual "sync now" requests.
 */
class SyncGoogleCalendar implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public GoogleAccount $account) {}

    public function handle(GoogleCalendarSync $sync): void
    {
        $sync->sync($this->account);
    }
}
