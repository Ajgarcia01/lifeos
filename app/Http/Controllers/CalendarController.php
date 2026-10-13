<?php

namespace App\Http\Controllers;

use App\Enums\EventCategory;
use App\Http\Resources\PersonalEventResource;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    /**
     * Month view (with leading/trailing days of adjacent weeks) for the requested month.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $today = $user->localToday();

        $month = $this->requestedMonth($request->query('month'), $today);
        $gridStart = $month->startOfWeek($user->week_starts_on);
        $gridEnd = $month->endOfMonth()->endOfWeek(($user->week_starts_on + 6) % 7);

        $events = $user->events()
            ->overlappingLocalDates($gridStart->toDateString(), $gridEnd->toDateString(), $user->timezone)
            ->get()
            ->sortBy(fn ($event) => $event->sortKey($user->timezone))
            ->values();

        return Inertia::render('calendar/Index', [
            'month' => $month->format('Y-m'),
            'today' => $today->toDateString(),
            'range' => ['start' => $gridStart->toDateString(), 'end' => $gridEnd->toDateString()],
            'events' => PersonalEventResource::collection($events)->resolve(),
            'categories' => array_column(EventCategory::cases(), 'value'),
            'hasGoogleAccount' => $user->googleAccount()->exists(),
        ]);
    }

    private function requestedMonth(mixed $value, CarbonImmutable $today): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return CarbonImmutable::createFromFormat('!Y-m', $value, $today->timezone);
        }

        return $today->startOfMonth();
    }
}
