<?php

namespace App\Models;

use App\Enums\DateFormat;
use App\Enums\Locale;
use App\Enums\UnitSystem;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string $timezone
 * @property Locale $locale
 * @property DateFormat $date_format
 * @property int $week_starts_on
 * @property UnitSystem $units
 * @property bool $daily_summary_enabled
 * @property string|null $daily_summary_time
 * @property bool $document_reminders_enabled
 * @property bool $birthday_reminders_enabled
 * @property bool $trip_reminders_enabled
 * @property int|null $weekly_workout_target
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name',
    'email',
    'password',
    'timezone',
    'locale',
    'date_format',
    'week_starts_on',
    'units',
    'daily_summary_enabled',
    'daily_summary_time',
    'document_reminders_enabled',
    'birthday_reminders_enabled',
    'trip_reminders_enabled',
    'weekly_workout_target',
])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Preference defaults, mirrored from the migration so new instances are complete before a refresh.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'timezone' => 'UTC',
        'locale' => 'en',
        'date_format' => 'd/m/Y',
        'week_starts_on' => 1,
        'units' => 'metric',
        'daily_summary_enabled' => false,
        'document_reminders_enabled' => true,
        'birthday_reminders_enabled' => true,
        'trip_reminders_enabled' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'locale' => Locale::class,
            'date_format' => DateFormat::class,
            'week_starts_on' => 'integer',
            'units' => UnitSystem::class,
            'daily_summary_enabled' => 'boolean',
            'document_reminders_enabled' => 'boolean',
            'birthday_reminders_enabled' => 'boolean',
            'trip_reminders_enabled' => 'boolean',
            'weekly_workout_target' => 'integer',
        ];
    }

    /**
     * @return HasMany<PersonalEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(PersonalEvent::class);
    }

    /**
     * @return HasMany<PersonalTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(PersonalTask::class);
    }

    /**
     * @return HasMany<HealthGoal, $this>
     */
    public function healthGoals(): HasMany
    {
        return $this->hasMany(HealthGoal::class);
    }

    /**
     * @return HasMany<Workout, $this>
     */
    public function workouts(): HasMany
    {
        return $this->hasMany(Workout::class);
    }

    /**
     * @return HasMany<Habit, $this>
     */
    public function habits(): HasMany
    {
        return $this->hasMany(Habit::class);
    }

    /**
     * @return HasMany<HabitLog, $this>
     */
    public function habitLogs(): HasMany
    {
        return $this->hasMany(HabitLog::class);
    }

    /**
     * @return HasMany<Trip, $this>
     */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    /**
     * @return HasMany<Person, $this>
     */
    public function people(): HasMany
    {
        return $this->hasMany(Person::class);
    }

    /**
     * @return HasMany<PersonalDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(PersonalDocument::class);
    }

    /**
     * @return HasMany<Memory, $this>
     */
    public function memories(): HasMany
    {
        return $this->hasMany(Memory::class);
    }

    /**
     * @return HasMany<Tag, $this>
     */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    /**
     * @return HasOne<GoogleAccount, $this>
     */
    public function googleAccount(): HasOne
    {
        return $this->hasOne(GoogleAccount::class);
    }

    /**
     * The current moment in the user's timezone.
     */
    public function localNow(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone);
    }

    /**
     * Today's date (Y-m-d) from the user's point of view.
     */
    public function localToday(): CarbonImmutable
    {
        return $this->localNow()->startOfDay();
    }

    /**
     * Start of the current week in the user's timezone, honoring their week start preference.
     */
    public function localStartOfWeek(?CarbonImmutable $date = null): CarbonImmutable
    {
        return ($date ?? $this->localNow())->startOfWeek($this->week_starts_on);
    }
}
