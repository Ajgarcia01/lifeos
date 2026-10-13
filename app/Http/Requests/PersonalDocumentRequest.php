<?php

namespace App\Http\Requests;

use App\Enums\DocumentType;
use App\Http\Requests\Concerns\AuthorizesRouteModel;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class PersonalDocumentRequest extends FormRequest
{
    use AuthorizesRouteModel;

    /**
     * Ownership is checked before validation (404 for other users' records).
     */
    public function authorize(): Response
    {
        return $this->authorizeRouteModel('document');
    }

    public const MAX_FILE_KB = 10240;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(DocumentType::class)],
            'identifier' => ['nullable', 'string', 'max:100'],
            'issued_on' => ['nullable', 'date_format:Y-m-d'],
            'expires_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:issued_on'],
            'reminder_days_before' => ['nullable', 'integer', 'min:0', 'max:365'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'file' => ['nullable', File::types(['pdf', 'jpg', 'jpeg', 'png', 'webp'])->max(self::MAX_FILE_KB)],
            'remove_file' => ['sometimes', 'boolean'],
            'remove_identifier' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * The identifier is write-only: an empty value keeps the stored one
     * unless the user explicitly asks to remove it.
     *
     * @return array<string, mixed>
     */
    public function documentAttributes(): array
    {
        $attributes = collect($this->validated())->except(['file', 'remove_file', 'remove_identifier'])->all();

        if ($this->boolean('remove_identifier')) {
            $attributes['identifier'] = null;
        } elseif (blank($attributes['identifier'] ?? null)) {
            unset($attributes['identifier']);
        }

        return $attributes;
    }
}
