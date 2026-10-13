<?php

namespace App\Models;

use App\Enums\SyncStatus;
use App\Models\Concerns\BelongsToUser;
use Carbon\CarbonImmutable;
use Database\Factories\GoogleAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A user's read-only Google Calendar connection.
 *
 * @property int $id
 * @property int $user_id
 * @property string $google_id
 * @property string $email
 * @property string $access_token
 * @property string|null $refresh_token
 * @property CarbonImmutable|null $token_expires_at
 * @property list<string>|null $scopes
 * @property string $calendar_id
 * @property CarbonImmutable|null $last_synced_at
 * @property SyncStatus|null $last_sync_status
 * @property string|null $last_sync_error
 */
class GoogleAccount extends Model
{
    /** @use HasFactory<GoogleAccountFactory> */
    use BelongsToUser, HasFactory;

    protected $fillable = [
        'google_id',
        'email',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'scopes',
    ];

    /**
     * Secrets must never be serialized (Inertia props, logs, JSON).
     *
     * @var list<string>
     */
    protected $hidden = ['access_token', 'refresh_token'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'immutable_datetime',
            'scopes' => 'array',
            'last_synced_at' => 'immutable_datetime',
            'last_sync_status' => SyncStatus::class,
        ];
    }

    /**
     * @return HasMany<PersonalEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(PersonalEvent::class);
    }

    public function tokenExpiresSoon(): bool
    {
        return $this->token_expires_at === null || $this->token_expires_at->lessThan(now()->addMinute());
    }
}
