<?php

namespace App\Services\Today;

use App\Http\Resources\PersonalEventResource;
use App\Http\Resources\PersonalTaskResource;
use App\Models\PersonalEvent;
use App\Models\User;
use App\Services\Health\HealthSummary;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Aggregates the user's day from every module. Nothing here is stored;
 * alerts are derived by TodayAlerts.
 */
class TodayService
{
    private CarbonImmutable $now;

    private string $today;

    private User $user;

    private Request $request;

    public function __construct(
        private readonly HealthSummary $healthSummary,
        private readonly TodayAlerts $alerts,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildFor(User $user, Request $request): array
    {
        $this->user = $user;
        $this->request = $request;
        $this->now = $user->localNow();
        $this->today = $this->now->toDateString();

        return [
            'date' => $this->today,
            'greeting' => $this->greeting(),
            'events' => $this->events(),
            'tasks' => $this->tasks(),
            'alerts' => $this->alerts->for($user, $this->now),
            'upcoming' => $this->upcoming(),
            'health' => $this->health(),
        ];
    }

    private function greeting(): string
    {
        $hour = (int) $this->now->format('G');

        return match (true) {
            $hour >= 5 && $hour < 12 => __('Good morning'),
            $hour >= 12 && $hour < 20 => __('Good afternoon'),
            default => __('Good evening'),
        };
    }

    /**
     * Today's events (local and Google) in chronological order, all-day first.
     *
     * @return array<int, array<string, mixed>>
     */
    private function events(): array
    {
        $events = $this->user->events()
            ->overlappingLocalDates($this->today, $this->today, $this->user->timezone)
            ->get()
            ->sortBy(fn (PersonalEvent $event) => $event->sortKey($this->user->timezone))
            ->values();

        return PersonalEventResource::collection($events)->resolve($this->request);
    }

    /**
     * Pending tasks that matter today: overdue, due today and undated ones.
     *
     * @return array<int, array<string, mixed>>
     */
    private function tasks(): array
    {
        $tasks = $this->user->tasks()
            ->with('related')
            ->pending()
            ->where(fn ($query) => $query->whereNull('due_date')->orWhere('due_date', '<=', $this->today))
            ->inDueOrder()
            ->limit(8)
            ->get();

        return PersonalTaskResource::collection($tasks)->resolve($this->request);
    }

    /**
     * Light weekly snapshot: sessions, distance, today's habits and the next goal.
     *
     * @return array<string, mixed>|null
     */
    private function health(): ?array
    {
        $week = $this->healthSummary->week($this->user);
        $habits = $this->healthSummary->habitsWeek($this->user);
        $nextGoal = $this->healthSummary->nextGoal($this->user);

        if ($week['sessions'] === 0 && $habits === [] && $nextGoal === null && $week['target'] === null) {
            return null;
        }

        return [
            'sessions' => $week['sessions'],
            'target' => $week['target'],
            'distance_km' => $week['distance_km'],
            'habits' => array_map(fn (array $habit) => [
                'id' => $habit['id'],
                'name' => $habit['name'],
                'done_today' => $habit['done_today'],
            ], $habits),
            'next_goal' => $nextGoal ? [
                'title' => $nextGoal->title,
                'target_date' => $nextGoal->target_date?->toDateString(),
                'type' => $nextGoal->type->value,
            ] : null,
        ];
    }

    /**
     * The next few events after today. Trips, birthdays and documents are
     * already surfaced as alerts, so they are not repeated here.
     *
     * @return array<int, array<string, mixed>>
     */
    private function upcoming(): array
    {
        $days = (int) config('lifeos.upcoming.days');
        $from = $this->now->addDay()->toDateString();
        $to = $this->now->addDays($days)->toDateString();
        $timezone = $this->user->timezone;

        return $this->user->events()
            ->overlappingLocalDates($from, $to, $timezone)
            ->get()
            ->filter(fn (PersonalEvent $event) => $event->localStartDate($timezone) >= $from)
            ->map(fn (PersonalEvent $event) => [
                'type' => 'event',
                'title' => $event->title,
                'date' => $event->localStartDate($timezone),
                'time' => $event->all_day ? null : $event->starts_at->setTimezone($timezone)->format('H:i'),
                'category' => $event->category->value,
                'href' => '/calendar?month='.substr($event->localStartDate($timezone), 0, 7),
            ])
            ->sortBy(fn (array $item) => $item['date'].' '.($item['time'] ?? '00:00'))
            ->take((int) config('lifeos.upcoming.limit'))
            ->values()
            ->all();
    }
}
