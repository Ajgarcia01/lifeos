<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Contracts\RelatableToTask;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasRelatedTasks;
use Carbon\CarbonImmutable;
use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Lightweight context about someone important. Not a CRM.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string|null $relationship
 * @property int|null $birthday_month
 * @property int|null $birthday_day
 * @property int|null $birth_year
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $notes
 * @property CarbonImmutable|null $last_seen_on
 */
class Person extends Model implements RelatableToTask
{
    /** @use HasFactory<PersonFactory> */
    use BelongsToUser, HasFactory, HasRelatedTasks;

    protected $table = 'people';

    protected $fillable = [
        'name',
        'relationship',
        'birthday_month',
        'birthday_day',
        'birth_year',
        'phone',
        'email',
        'notes',
        'last_seen_on',
    ];

    protected function casts(): array
    {
        return [
            'birthday_month' => 'integer',
            'birthday_day' => 'integer',
            'birth_year' => 'integer',
            'last_seen_on' => DateOnly::class,
        ];
    }

    public function relationLabel(): string
    {
        return $this->name;
    }

    public function hasBirthday(): bool
    {
        return $this->birthday_month !== null && $this->birthday_day !== null;
    }

    /**
     * Next occurrence of the birthday on or after the given local date.
     * 29 February is celebrated on 28 February in non-leap years.
     */
    public function nextBirthday(CarbonImmutable $today): ?CarbonImmutable
    {
        if (! $this->hasBirthday()) {
            return null;
        }

        // Compare calendar dates only: the user's local "today" as a plain date.
        $today = CarbonImmutable::parse($today->toDateString(), 'UTC');
        $candidate = $this->birthdayInYear($today->year);

        return $candidate->lessThan($today) ? $this->birthdayInYear($today->year + 1) : $candidate;
    }

    /**
     * Age the person turns on their next birthday, when the year is known.
     */
    public function turningAge(CarbonImmutable $today): ?int
    {
        $next = $this->nextBirthday($today);

        return $next !== null && $this->birth_year !== null ? $next->year - $this->birth_year : null;
    }

    private function birthdayInYear(int $year): CarbonImmutable
    {
        $day = $this->birthday_day;

        if ($this->birthday_month === 2 && $day === 29 && ! checkdate(2, 29, $year)) {
            $day = 28;
        }

        return CarbonImmutable::create($year, $this->birthday_month, $day, 0, 0, 0, 'UTC');
    }
}
