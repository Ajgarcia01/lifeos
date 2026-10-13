<?php

namespace App\Http\Controllers\Settings;

use App\Enums\DateFormat;
use App\Enums\Locale;
use App\Enums\UnitSystem;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PreferencesUpdateRequest;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PreferencesController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/Preferences', [
            'preferences' => [
                'timezone' => $user->timezone,
                'locale' => $user->locale->value,
                'date_format' => $user->date_format->value,
                'week_starts_on' => $user->week_starts_on,
                'units' => $user->units->value,
                'daily_summary_enabled' => $user->daily_summary_enabled,
                'daily_summary_time' => $user->daily_summary_time ? substr($user->daily_summary_time, 0, 5) : null,
                'document_reminders_enabled' => $user->document_reminders_enabled,
                'birthday_reminders_enabled' => $user->birthday_reminders_enabled,
                'trip_reminders_enabled' => $user->trip_reminders_enabled,
            ],
            'options' => [
                'timezones' => DateTimeZone::listIdentifiers(),
                'locales' => array_map(
                    fn (Locale $locale) => ['value' => $locale->value, 'label' => $locale->label()],
                    Locale::cases(),
                ),
                'dateFormats' => array_column(DateFormat::cases(), 'value'),
                'units' => array_column(UnitSystem::cases(), 'value'),
            ],
        ]);
    }

    public function update(PreferencesUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (! $data['daily_summary_enabled']) {
            $data['daily_summary_time'] = null;
        }

        $request->user()->update($data);

        app()->setLocale($request->user()->locale->value);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Preferences saved.')]);

        return to_route('preferences.edit');
    }
}
