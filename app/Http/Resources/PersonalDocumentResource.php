<?php

namespace App\Http\Resources;

use App\Models\PersonalDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The storage path and the full identifier are never included; files and
 * identifiers are fetched through authorized routes only when needed.
 *
 * @mixin PersonalDocument
 */
class PersonalDocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $today = $request->user()->localToday()->toDateString();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type->value,
            // The full identifier is only revealed on demand (documents.identifier).
            'identifier_masked' => $this->maskedIdentifier(),
            'identifier_url' => $this->maskedIdentifier() !== null ? route('documents.identifier', $this->resource) : null,
            'issued_on' => $this->issued_on?->toDateString(),
            'expires_on' => $this->expires_on?->toDateString(),
            'reminder_days_before' => $this->reminder_days_before,
            'notes' => $this->notes,
            'status' => $this->expiryStatus($today),
            'days_until_expiry' => $this->daysUntilExpiry($today),
            'file' => $this->hasFile() ? [
                'name' => $this->file_original_name,
                'size' => $this->file_size,
                'mime' => $this->file_mime,
                'url' => route('documents.file', $this->resource),
            ] : null,
        ];
    }
}
