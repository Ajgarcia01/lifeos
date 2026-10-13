<?php

namespace App\Services\Today;

use App\Models\HealthGoal;
use App\Models\Person;
use App\Models\PersonalDocument;
use App\Models\PersonalTask;
use App\Models\Trip;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Derives "keep in mind" alerts from source data in every module. Each
 * kind of reminder honors the user's notification preferences; nothing is
 * stored.
 */
class TodayAlerts
{
    private const SEVERITY_ORDER = ['danger' => 0, 'warning' => 1, 'info' => 2];

    private User $user;

    private CarbonImmutable $now;

    private string $today;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function for(User $user, CarbonImmutable $now): array
    {
        $this->user = $user;
        $this->now = $now;
        $this->today = $now->toDateString();

        return collect()
            ->merge($this->tasks())
            ->merge($this->goals())
            ->merge($user->trip_reminders_enabled ? $this->trips() : [])
            ->merge($user->birthday_reminders_enabled ? $this->birthdays() : [])
            ->merge($user->document_reminders_enabled ? $this->documents() : [])
            ->sortBy(fn (array $alert) => [self::SEVERITY_ORDER[$alert['severity']], $alert['date'] ?? '9999-12-31'])
            ->values()
            ->all();
    }

    /**
     * One aggregated alert for overdue tasks and one for tasks due today.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function tasks(): Collection
    {
        $dueSoon = $this->user->tasks()
            ->pending()
            ->whereNotNull('due_date')
            ->where('due_date', '<=', $this->today)
            ->get();

        $overdue = $dueSoon->filter(fn (PersonalTask $task) => $task->isOverdue($this->now));
        $dueToday = $dueSoon->reject(fn (PersonalTask $task) => $task->isOverdue($this->now));

        $alerts = collect();

        if ($overdue->isNotEmpty()) {
            $alerts->push($this->alert(
                type: 'task',
                severity: 'warning',
                title: trans_choice(':count overdue task|:count overdue tasks', $overdue->count()),
                href: '/tasks?filter=today',
            ));
        }

        if ($dueToday->isNotEmpty()) {
            $alerts->push($this->alert(
                type: 'task',
                severity: 'info',
                title: trans_choice(':count task due today|:count tasks due today', $dueToday->count()),
                href: '/tasks?filter=today',
            ));
        }

        return $alerts;
    }

    /**
     * Active goals whose target date is close, or has passed without being marked achieved.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function goals(): Collection
    {
        $until = $this->now->addDays((int) config('lifeos.alerts.goal_days'))->toDateString();

        return $this->user->healthGoals()
            ->active()
            ->whereNotNull('target_date')
            ->where('target_date', '<=', $until)
            ->orderBy('target_date')
            ->get()
            ->map(function (HealthGoal $goal) {
                $days = $this->daysUntil($goal->target_date->toDateString());
                $progress = $goal->progressPercent();

                return $this->alert(
                    type: 'goal',
                    severity: 'info',
                    title: match (true) {
                        $days < 0 => $this->text('Review your goal “:title”', ['title' => $goal->title]),
                        $days === 0 => $this->text('“:title” is today', ['title' => $goal->title]),
                        default => trans_choice('“:title” in :count day|“:title” in :count days', $days, ['title' => $goal->title]),
                    },
                    description: $progress !== null ? trans_choice(':percent% done', $progress, ['percent' => $progress]) : null,
                    date: $goal->target_date->toDateString(),
                    href: '/health',
                );
            });
    }

    /**
     * Trips in progress or starting soon (cancelled trips are ignored).
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function trips(): Collection
    {
        $until = $this->now->addDays((int) config('lifeos.alerts.trip_days'))->toDateString();

        return $this->user->trips()
            ->notCancelled()
            ->where('starts_on', '<=', $until)
            ->where('ends_on', '>=', $this->today)
            ->orderBy('starts_on')
            ->get()
            ->map(function (Trip $trip) {
                $start = $trip->starts_on->toDateString();
                $days = $this->daysUntil($start);

                if ($days <= 0) {
                    return $this->alert(
                        type: 'trip',
                        severity: 'info',
                        title: $days === 0
                            ? $this->text('“:name” starts today', ['name' => $trip->name])
                            : $this->text('You are in :destination', ['destination' => $trip->destination]),
                        description: $this->text('Day :day of :total', ['day' => 1 - $days, 'total' => $trip->durationInDays()]),
                        date: $start,
                        href: '/trips/'.$trip->id,
                    );
                }

                return $this->alert(
                    type: 'trip',
                    severity: 'info',
                    title: trans_choice('“:name” in :count day|“:name” in :count days', $days, ['name' => $trip->name]),
                    description: $trip->destination,
                    date: $start,
                    href: '/trips/'.$trip->id,
                );
            });
    }

    /**
     * Birthdays in the next few days (people with an unknown year get no age).
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function birthdays(): Collection
    {
        $window = (int) config('lifeos.alerts.birthday_days');

        return $this->user->people()
            ->whereNotNull('birthday_month')
            ->whereNotNull('birthday_day')
            ->get()
            ->map(fn (Person $person) => [$person, $this->daysUntil($person->nextBirthday($this->now)->toDateString())])
            ->filter(fn (array $entry) => $entry[1] <= $window)
            ->sortBy(fn (array $entry) => $entry[1])
            ->map(function (array $entry) {
                /** @var Person $person */
                [$person, $days] = $entry;
                $age = $person->turningAge($this->now);

                return $this->alert(
                    type: 'birthday',
                    severity: 'info',
                    title: match (true) {
                        $days === 0 => $this->text('It’s :name’s birthday today', ['name' => $person->name]),
                        $age !== null => trans_choice(':name turns :age in :count day|:name turns :age in :count days', $days, ['name' => $person->name, 'age' => $age]),
                        default => trans_choice(':name’s birthday in :count day|:name’s birthday in :count days', $days, ['name' => $person->name]),
                    },
                    description: $days === 0 && $age !== null ? $this->text('Turns :age', ['age' => $age]) : null,
                    date: $person->nextBirthday($this->now)->toDateString(),
                    href: '/life/people/'.$person->id,
                );
            })
            ->values();
    }

    /**
     * Documents that are expired or inside their reminder window.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function documents(): Collection
    {
        return $this->user->documents()
            ->whereNotNull('expires_on')
            ->orderBy('expires_on')
            ->get()
            ->filter(fn (PersonalDocument $document) => in_array($document->expiryStatus($this->today), ['expired', 'expiring'], true))
            ->map(function (PersonalDocument $document) {
                $days = (int) $document->daysUntilExpiry($this->today);

                return $this->alert(
                    type: 'document',
                    severity: $days < 0 ? 'danger' : 'warning',
                    title: match (true) {
                        $days < 0 => $this->text(':name has expired', ['name' => $document->name]),
                        $days === 0 => $this->text(':name expires today', ['name' => $document->name]),
                        default => trans_choice(':name expires in :count day|:name expires in :count days', $days, ['name' => $document->name]),
                    },
                    date: $document->expires_on->toDateString(),
                    href: '/documents',
                );
            })
            ->values();
    }

    /**
     * Whole days from the user's today until a local date (negative when past).
     */
    private function daysUntil(string $date): int
    {
        return (int) CarbonImmutable::parse($this->today, 'UTC')->diffInDays(CarbonImmutable::parse($date, 'UTC'), false);
    }

    /**
     * Translated single-line copy (JSON translations always resolve to strings).
     *
     * @param  array<string, string|int>  $replace
     */
    private function text(string $key, array $replace = []): string
    {
        $value = __($key, $replace);

        return is_string($value) ? $value : $key;
    }

    /**
     * @return array<string, mixed>
     */
    private function alert(string $type, string $severity, string $title, ?string $description = null, ?string $date = null, ?string $href = null): array
    {
        return compact('type', 'severity', 'title', 'description', 'date', 'href');
    }
}
