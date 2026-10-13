<?php

namespace App\Http\Requests;

use App\Enums\EventCategory;
use App\Http\Requests\Concerns\AuthorizesRouteModel;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates local events. Dates and times arrive as the user's wall-clock
 * values and are converted to storage values by `eventAttributes()`.
 */
class PersonalEventRequest extends FormRequest
{
    use AuthorizesRouteModel;

    /**
     * Ownership is checked before validation (404 for other users' records).
     */
    public function authorize(): Response
    {
        return $this->authorizeRouteModel('event');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'category' => ['required', Rule::enum(EventCategory::class)],
            'all_day' => ['required', 'boolean'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['nullable', 'date_format:H:i', 'required_if:all_day,false,0'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'end_time' => ['nullable', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || $this->boolean('all_day')) {
                    return;
                }

                [$start, $end] = $this->instants();

                if ($end !== null && $end->lessThan($start)) {
                    $validator->errors()->add('end_time', __('The event must end after it starts.'));
                }
            },
        ];
    }

    /**
     * Storage attributes for the event.
     *
     * @return array<string, mixed>
     */
    public function eventAttributes(): array
    {
        [$start, $end] = $this->instants();

        return [
            'title' => $this->validated('title'),
            'description' => $this->validated('description'),
            'location' => $this->validated('location'),
            'category' => $this->validated('category'),
            'all_day' => $this->boolean('all_day'),
            'starts_at' => $start,
            'ends_at' => $end,
        ];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable|null}
     */
    private function instants(): array
    {
        $startDate = (string) $this->input('start_date');
        $endDate = $this->input('end_date');

        if ($this->boolean('all_day')) {
            // Floating dates: stored as-is, never shifted between timezones.
            return [
                CarbonImmutable::parse($startDate, 'UTC')->startOfDay(),
                $endDate ? CarbonImmutable::parse($endDate, 'UTC')->startOfDay() : null,
            ];
        }

        $timezone = $this->user()->timezone;
        $start = LocalTime::toUtc($startDate, $this->input('start_time'), $timezone);

        $endTime = $this->input('end_time');
        $end = null;

        if ($endTime) {
            $end = LocalTime::toUtc($endDate ?: $startDate, $endTime, $timezone);

            // "22:00 – 01:00" without an end date means the event ends the next day.
            if (! $endDate && $end->lessThan($start)) {
                $end = LocalTime::toUtc(CarbonImmutable::parse($startDate)->addDay()->toDateString(), $endTime, $timezone);
            }
        } elseif ($endDate && $endDate !== $startDate) {
            $end = LocalTime::toUtc($endDate, $this->input('start_time'), $timezone);
        }

        return [$start, $end];
    }
}
