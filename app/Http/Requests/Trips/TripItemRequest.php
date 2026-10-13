<?php

namespace App\Http\Requests\Trips;

use App\Enums\TripItemType;
use App\Http\Requests\Concerns\AuthorizesRouteModel;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Item dates/times are the local times at the destination and are stored
 * as floating values.
 */
class TripItemRequest extends FormRequest
{
    use AuthorizesRouteModel;

    /**
     * Ownership is checked before validation (404 for other users' records).
     */
    public function authorize(): Response
    {
        return $this->authorizeRouteModel('trip');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TripItemType::class)],
            'title' => ['required', 'string', 'max:255'],
            'start_date' => ['nullable', 'date_format:Y-m-d', 'required_with:start_time'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'required_with:end_time'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:255'],
            'booking_reference' => ['nullable', 'string', 'max:100'],
            'url' => ['nullable', 'url:http,https', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                [$start, $end] = [$this->combined('start'), $this->combined('end')];

                if ($start !== null && $end !== null && $end < $start) {
                    $validator->errors()->add('end_date', __('The end must be after the start.'));
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function itemAttributes(): array
    {
        return [
            ...collect($this->validated())->except(['start_date', 'start_time', 'end_date', 'end_time'])->all(),
            'starts_at' => $this->combined('start'),
            'ends_at' => $this->combined('end'),
            // Remember whether a time was given, so 00:00 is not confused with "no time".
            'metadata' => [
                'has_start_time' => $this->filled('start_time'),
                'has_end_time' => $this->filled('end_time'),
            ],
        ];
    }

    private function combined(string $prefix): ?string
    {
        $date = $this->input("{$prefix}_date");

        if (! $date) {
            return null;
        }

        return $date.' '.($this->input("{$prefix}_time") ?: '00:00').':00';
    }
}
