<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesRouteModel;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MemoryRequest extends FormRequest
{
    use AuthorizesRouteModel;

    /**
     * Ownership is checked before validation (404 for other users' records).
     */
    public function authorize(): Response
    {
        return $this->authorizeRouteModel('memory');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:10000'],
            'category' => ['nullable', 'string', 'max:50'],
            'happened_on' => ['nullable', 'date_format:Y-m-d'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:50'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function memoryAttributes(): array
    {
        return collect($this->validated())->except('tags')->all();
    }

    /**
     * @return list<string>
     */
    public function tagNames(): array
    {
        return array_values(array_filter(
            array_map(fn ($name) => trim((string) $name), $this->validated('tags') ?? []),
            fn (string $name) => $name !== '',
        ));
    }
}
