<?php

namespace App\Http\Requests\Settings;

use App\Enums\DateFormat;
use App\Enums\Locale;
use App\Enums\UnitSystem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PreferencesUpdateRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'timezone' => ['required', 'string', 'timezone:all'],
            'locale' => ['required', Rule::enum(Locale::class)],
            'date_format' => ['required', Rule::enum(DateFormat::class)],
            'week_starts_on' => ['required', 'integer', Rule::in([0, 1, 6])],
            'units' => ['required', Rule::enum(UnitSystem::class)],
            'daily_summary_enabled' => ['required', 'boolean'],
            'daily_summary_time' => ['nullable', 'date_format:H:i', 'required_if_accepted:daily_summary_enabled'],
            'document_reminders_enabled' => ['required', 'boolean'],
            'birthday_reminders_enabled' => ['required', 'boolean'],
            'trip_reminders_enabled' => ['required', 'boolean'],
        ];
    }
}
