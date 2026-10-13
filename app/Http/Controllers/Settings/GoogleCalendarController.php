<?php

namespace App\Http\Controllers\Settings;

use App\Enums\SyncStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SyncGoogleCalendar;
use App\Services\Google\GoogleCalendarClient;
use App\Services\Google\GoogleCalendarSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use Throwable;

/**
 * Connect, sync and disconnect the user's Google Calendar.
 * The connection status is shown on the integrations page.
 */
class GoogleCalendarController extends Controller
{
    public function redirect(): RedirectResponse
    {
        abort_unless(self::configured(), 404);

        $provider = Socialite::driver('google');
        abort_unless($provider instanceof AbstractProvider, 500);

        return $provider
            ->scopes(['openid', 'email', config('services.google.calendar_scope')])
            // Offline access + consent so Google returns a refresh token.
            ->with(['access_type' => 'offline', 'prompt' => 'consent', 'include_granted_scopes' => 'true'])
            ->redirect();
    }

    public function callback(Request $request, GoogleCalendarClient $client): RedirectResponse
    {
        abort_unless(self::configured(), 404);

        if ($request->filled('error')) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('Google connection was cancelled.')]);

            return to_route('integrations.edit');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            $googleUser = null;
        }

        if (! $googleUser instanceof GoogleUser) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('We could not connect to Google. Please try again.')]);

            return to_route('integrations.edit');
        }

        $granted = $googleUser->approvedScopes;

        if (! in_array(config('services.google.calendar_scope'), $granted, true)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Calendar access was not granted.')]);

            return to_route('integrations.edit');
        }

        $user = $request->user();
        $existing = $user->googleAccount;

        // A different Google account replaces the old connection and its events.
        if ($existing && $existing->google_id !== $googleUser->getId()) {
            $client->revoke($existing);
            $existing->delete();
            $existing = null;
        }

        $account = $existing ?? $user->googleAccount()->make();
        $account->fill([
            'google_id' => $googleUser->getId(),
            'email' => $googleUser->getEmail(),
            'access_token' => $googleUser->token,
            // Google only sends a refresh token on first consent; keep the old one otherwise.
            'refresh_token' => $googleUser->refreshToken ?: $account->refresh_token,
            'token_expires_at' => now()->addSeconds(($googleUser->expiresIn ?: 3600)),
            'scopes' => array_values($granted),
        ]);
        $account->user_id = $user->id;
        $account->save();

        // The first sync can take a while; let the queue worker do it.
        SyncGoogleCalendar::dispatch($account);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Google Calendar connected. Your events will appear in a moment.')]);

        return to_route('integrations.edit');
    }

    public function sync(Request $request, GoogleCalendarSync $sync): RedirectResponse
    {
        $account = $request->user()->googleAccount;

        abort_if($account === null, 404);

        $result = $sync->sync($account);

        $account->refresh();

        Inertia::flash('toast', match (true) {
            $result === null => ['type' => 'info', 'message' => __('A synchronization is already running. Try again in a minute.')],
            $account->last_sync_status === SyncStatus::Success => ['type' => 'success', 'message' => __('Calendar synchronized.')],
            default => ['type' => 'error', 'message' => __($account->last_sync_error ?? 'Synchronization failed.')],
        });

        return back();
    }

    public function destroy(Request $request, GoogleCalendarClient $client): RedirectResponse
    {
        $account = $request->user()->googleAccount;

        if ($account !== null) {
            $client->revoke($account);
            // Synchronized events are removed with the connection (FK cascade).
            $account->delete();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Google Calendar disconnected.')]);

        return to_route('integrations.edit');
    }

    public static function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }
}
