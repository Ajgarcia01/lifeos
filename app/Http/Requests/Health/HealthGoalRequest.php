<?php

namespace App\Http\Requests\Health;

use App\Enums\HealthGoalStatus;
use App\Enums\HealthGoalType;
use App\Http\Requests\Concerns\AuthorizesRouteModel;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HealthGoalRequest extends FormRequest
{
    use AuthorizesRouteModel;

    /**
     * Ownership is checked before validation (404 for other users' records).
     */
    public function authorize(): Response
    {
        return $this->authorizeRouteModel('goal');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::enum(HealthGoalType::class)],
            'target_value' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'current_value' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'unit' => ['nullable', 'string', 'max:20'],
            'target_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['required', Rule::enum(HealthGoalStatus::class)],
        ];
    }
}
