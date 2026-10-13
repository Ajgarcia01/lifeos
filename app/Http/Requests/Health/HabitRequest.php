<?php

namespace App\Http\Requests\Health;

use App\Enums\HabitFrequency;
use App\Http\Requests\Concerns\AuthorizesRouteModel;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HabitRequest extends FormRequest
{
    use AuthorizesRouteModel;

    /**
     * Ownership is checked before validation (404 for other users' records).
     */
    public function authorize(): Response
    {
        return $this->authorizeRouteModel('habit');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'frequency' => ['required', Rule::enum(HabitFrequency::class)],
            'target_per_week' => ['nullable', 'integer', 'min:1', 'max:7', 'required_if:frequency,weekly'],
            'active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function habitAttributes(): array
    {
        $data = $this->validated();

        if ($data['frequency'] === HabitFrequency::Daily->value) {
            $data['target_per_week'] = null;
        }

        return $data;
    }
}
