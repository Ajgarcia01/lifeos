<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Overview of the external services the user can connect to Life OS.
 * Only non-sensitive metadata is ever passed to the frontend.
 */
class IntegrationsController extends Controller
{
    public function edit(Request $request): Response
    {
        $account = $request->user()->googleAccount;

        return Inertia::render('settings/Integrations', [
            'google' => [
                'configured' => GoogleCalendarController::configured(),
                'account' => $account ? [
                    'email' => $account->email,
                    'calendar_id' => $account->calendar_id,
                    'last_synced_at' => $account->last_synced_at?->toIso8601ZuluString(),
                    'last_sync_status' => $account->last_sync_status?->value,
                    'last_sync_error' => $account->last_sync_error,
                    'events_count' => $account->events()->count(),
                ] : null,
            ],
        ]);
    }
}
