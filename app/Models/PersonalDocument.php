<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Contracts\RelatableToTask;
use App\Enums\DocumentType;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasRelatedTasks;
use Carbon\CarbonImmutable;
use Database\Factories\PersonalDocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property DocumentType $type
 * @property string|null $identifier
 * @property CarbonImmutable|null $issued_on
 * @property CarbonImmutable|null $expires_on
 * @property int|null $reminder_days_before
 * @property string|null $notes
 * @property string|null $file_path
 * @property string|null $file_original_name
 * @property string|null $file_mime
 * @property int|null $file_size
 */
class PersonalDocument extends Model implements RelatableToTask
{
    /** @use HasFactory<PersonalDocumentFactory> */
    use BelongsToUser, HasFactory, HasRelatedTasks;

    public const STORAGE_DISK = 'local';

    protected $fillable = [
        'name',
        'type',
        'identifier',
        'issued_on',
        'expires_on',
        'reminder_days_before',
        'notes',
    ];

    /**
     * The storage path is an internal detail and is never serialized.
     *
     * @var list<string>
     */
    protected $hidden = ['file_path', 'identifier'];

    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'identifier' => 'encrypted',
            'issued_on' => DateOnly::class,
            'expires_on' => DateOnly::class,
            'reminder_days_before' => 'integer',
            'file_size' => 'integer',
        ];
    }

    public function relationLabel(): string
    {
        return $this->name;
    }

    public function hasFile(): bool
    {
        return $this->file_path !== null;
    }

    public function reminderDays(): int
    {
        return $this->reminder_days_before ?? (int) config('lifeos.alerts.document_days');
    }

    /**
     * Whole days until expiry from the user's local today (negative once expired).
     */
    public function daysUntilExpiry(string $today): ?int
    {
        if ($this->expires_on === null) {
            return null;
        }

        return (int) CarbonImmutable::parse($today, 'UTC')->diffInDays($this->expires_on, false);
    }

    /**
     * none | valid | expiring | expired, relative to the user's local today.
     */
    public function expiryStatus(string $today): string
    {
        $days = $this->daysUntilExpiry($today);

        return match (true) {
            $days === null => 'none',
            $days < 0 => 'expired',
            $days <= $this->reminderDays() => 'expiring',
            default => 'valid',
        };
    }

    /**
     * Identifier with all but the last four characters hidden.
     */
    public function maskedIdentifier(): ?string
    {
        if ($this->identifier === null || $this->identifier === '') {
            return null;
        }

        $visible = mb_substr($this->identifier, -4);

        return str_repeat('•', max(0, min(8, mb_strlen($this->identifier) - 4))).$visible;
    }
}
