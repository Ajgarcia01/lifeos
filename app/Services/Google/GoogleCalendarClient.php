<?php

namespace App\Services\Google;

use App\Models\GoogleAccount;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Minimal read-only Google Calendar API client. Keeps the access token
 * fresh using the stored refresh token. Tokens are never logged.
 */
class GoogleCalendarClient
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const REVOKE_URL = 'https://oauth2.googleapis.com/revoke';

    private const EVENTS_URL = 'https://www.googleapis.com/calendar/v3/calendars/%s/events';

    /**
     * All event instances (recurring events expanded) inside the window.
     *
     * @return list<array<string, mixed>>
     */
    public function events(GoogleAccount $account, string $timeMin, string $timeMax): array
    {
        $events = [];
        $pageToken = null;

        do {
            $response = Http::withToken($this->accessToken($account))
                ->acceptJson()
                ->timeout(20)
                ->get(sprintf(self::EVENTS_URL, rawurlencode($account->calendar_id)), array_filter([
                    'singleEvents' => 'true',
                    'orderBy' => 'startTime',
                    'showDeleted' => 'true',
                    'timeMin' => $timeMin,
                    'timeMax' => $timeMax,
                    'maxResults' => 250,
                    'pageToken' => $pageToken,
                ]));

            if ($response->status() === 401) {
                throw new GoogleReconnectRequired('Google rejected the access token.');
            }

            $response->throw();

            array_push($events, ...($response->json('items') ?? []));
            $pageToken = $response->json('nextPageToken');
        } while ($pageToken);

        return $events;
    }

    /**
     * Best-effort revocation when the user disconnects.
     */
    public function revoke(GoogleAccount $account): void
    {
        $token = $account->refresh_token ?? $account->access_token;

        try {
            Http::asForm()->timeout(10)->post(self::REVOKE_URL, ['token' => $token]);
        } catch (\Throwable) {
            // The local connection is removed regardless.
        }
    }

    private function accessToken(GoogleAccount $account): string
    {
        if (! $account->tokenExpiresSoon()) {
            return $account->access_token;
        }

        if ($account->refresh_token === null) {
            throw new GoogleReconnectRequired('No refresh token is stored.');
        }

        $response = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'refresh_token' => $account->refresh_token,
            'grant_type' => 'refresh_token',
        ]);

        // Only a rejected grant needs the user; e.g. invalid_client is a server configuration error.
        if ($response->json('error') === 'invalid_grant') {
            throw new GoogleReconnectRequired('Google refused to refresh the access token.');
        }

        try {
            $response->throw();
        } catch (RequestException $exception) {
            // Never surface the response body: it may echo credentials.
            throw new \RuntimeException('Google token refresh failed with status '.$response->status().'.', 0, $exception);
        }

        $account->forceFill([
            'access_token' => $response->json('access_token'),
            'token_expires_at' => now()->addSeconds((int) $response->json('expires_in', 3600)),
        ])->save();

        return $account->access_token;
    }
}
