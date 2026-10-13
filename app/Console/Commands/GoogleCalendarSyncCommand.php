<?php

namespace App\Console\Commands;

use App\Jobs\SyncGoogleCalendar;
use App\Models\GoogleAccount;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('google:calendar-sync {--user= : Only sync the account of this user id} {--now : Run in this process instead of queueing}')]
#[Description('Synchronize connected Google calendars (read-only).')]
class GoogleCalendarSyncCommand extends Command
{
    public function handle(): int
    {
        $accounts = GoogleAccount::query()
            ->when($this->option('user'), fn ($query, $userId) => $query->where('user_id', $userId))
            ->get();

        foreach ($accounts as $account) {
            if ($this->option('now')) {
                SyncGoogleCalendar::dispatchSync($account);
            } else {
                SyncGoogleCalendar::dispatch($account);
            }
        }

        $this->components->info(sprintf(
            '%d Google account(s) %s.',
            $accounts->count(),
            $this->option('now') ? 'synchronized' : 'queued for synchronization',
        ));

        return self::SUCCESS;
    }
}
