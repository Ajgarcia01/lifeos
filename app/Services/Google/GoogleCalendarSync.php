<?php

namespace App\Services\Google;

use App\Enums\EventCategory;
use App\Enums\EventSource;
use App\Enums\SyncStatus;
use App\Models\GoogleAccount;
use App\Models\PersonalEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mirrors a window of a Google calendar into personal_events (read-only).
 * Events are matched by account + calendar + Google id, so repeated syncs
 * update rows instead of duplicating them; events Google no longer returns
 * (or reports as cancelled) are removed locally.
 */
class GoogleCalendarSync
{
    public function __construct(private readonly GoogleCalendarClient $client) {}

    /**
     * @return int|null Number of events kept, or null when another sync of this account is already running.
     */
    public function sync(GoogleAccount $account): ?int
    {
        $lock = Cache::lock("google-calendar-sync:{$account->id}", 600);

        if (! $lock->get()) {
            return null;
        }

        try {
            return $this->run($account);
        } finally {
            $lock->release();
        }
    }

    private function run(GoogleAccount $account): int
    {
        $from = now()->subDays((int) config('services.google.sync_past_days'))->startOfDay();
        $to = now()->addDays((int) config('services.google.sync_future_days'))->endOfDay();

        try {
            $items = $this->client->events($account, $from->toRfc3339String(), $to->toRfc3339String());

            $kept = DB::transaction(fn () => $this->store($account, $items, $from, $to));

            $account->forceFill([
                'last_synced_at' => now(),
                'last_sync_status' => SyncStatus::Success,
                'last_sync_error' => null,
            ])->save();

            return $kept;
        } catch (GoogleReconnectRequired $exception) {
            $this->fail($account, SyncStatus::Reconnect, 'Google access was revoked or expired. Please reconnect your account.', $exception);
        } catch (Throwable $exception) {
            $this->fail($account, SyncStatus::Failed, 'Google Calendar could not be reached. It will be retried automatically.', $exception);
        }

        return 0;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function store(GoogleAccount $account, array $items, CarbonImmutable $from, CarbonImmutable $to): int
    {
        $seen = [];

        foreach ($items as $item) {
            $externalId = $item['id'] ?? null;

            if (! is_string($externalId) || ($item['status'] ?? null) === 'cancelled') {
                continue;
            }

            $attributes = $this->map($item);

            if ($attributes === null) {
                continue;
            }

            $key = [
                'google_account_id' => $account->id,
                'calendar_id' => $account->calendar_id,
                'external_id' => $externalId,
            ];

            $event = PersonalEvent::query()->where($key)->first() ?? new PersonalEvent;

            $event->forceFill([
                ...$key,
                ...$attributes,
                'user_id' => $account->user_id,
                'source' => EventSource::Google,
            ])->save();

            $seen[] = $event->id;
        }

        // Anything inside the window that Google did not return was deleted there.
        PersonalEvent::query()
            ->where('google_account_id', $account->id)
            ->whereNotIn('id', $seen)
            ->where('starts_at', '<=', $to)
            ->where(fn ($query) => $query->where('ends_at', '>=', $from)->orWhere('starts_at', '>=', $from))
            ->delete();

        return count($seen);
    }

    /**
     * Translate a Google event into personal_events attributes.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function map(array $item): ?array
    {
        $start = $item['start'] ?? [];
        $end = $item['end'] ?? [];

        if (isset($start['date'])) {
            // All-day: Google's end date is exclusive; ours is the inclusive last day.
            $startsAt = CarbonImmutable::parse($start['date'], 'UTC')->startOfDay();
            $endsAt = isset($end['date'])
                ? CarbonImmutable::parse($end['date'], 'UTC')->startOfDay()->subDay()
                : $startsAt;
            $allDay = true;
        } elseif (isset($start['dateTime'])) {
            $startsAt = CarbonImmutable::parse($start['dateTime'])->utc();
            $endsAt = isset($end['dateTime']) ? CarbonImmutable::parse($end['dateTime'])->utc() : null;
            $allDay = false;
        } else {
            return null;
        }

        if ($endsAt !== null && $endsAt->lessThan($startsAt)) {
            $endsAt = $startsAt;
        }

        return [
            'title' => Str::limit((string) ($item['summary'] ?? __('(No title)')), 250, '…'),
            'description' => isset($item['description']) ? Str::limit(strip_tags((string) $item['description']), 5000, '…') : null,
            'location' => isset($item['location']) ? Str::limit((string) $item['location'], 250, '…') : null,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'all_day' => $allDay,
            'category' => EventCategory::Other,
            'metadata' => [
                'html_link' => $this->safeLink($item['htmlLink'] ?? null),
            ],
        ];
    }

    private function safeLink(mixed $link): ?string
    {
        return is_string($link) && str_starts_with($link, 'https://') ? $link : null;
    }

    private function fail(GoogleAccount $account, SyncStatus $status, string $message, Throwable $exception): void
    {
        // Log the failure class only; responses could contain sensitive data.
        Log::warning('Google Calendar sync failed', [
            'google_account_id' => $account->id,
            'exception' => $exception::class,
        ]);

        $account->forceFill([
            'last_sync_status' => $status,
            'last_sync_error' => Str::limit($message, 250),
        ])->save();
    }
}
