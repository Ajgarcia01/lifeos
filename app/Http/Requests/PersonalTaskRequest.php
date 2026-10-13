<?php

namespace App\Http\Requests;

use App\Enums\TaskCategory;
use App\Enums\TaskPriority;
use App\Http\Requests\Concerns\AuthorizesRouteModel;
use App\Support\TaskRelations;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PersonalTaskRequest extends FormRequest
{
    use AuthorizesRouteModel;

    /**
     * Ownership is checked before validation (404 for other users' records).
     */
    public function authorize(): Response
    {
        return $this->authorizeRouteModel('task');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'due_time' => ['nullable', 'date_format:H:i'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'category' => ['required', Rule::enum(TaskCategory::class)],
            'related_type' => ['nullable', 'string', Rule::in(TaskRelations::aliases())],
            'related_id' => ['nullable', 'integer', 'required_with:related_type'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->filled('due_time') && ! $this->filled('due_date')) {
                    $validator->errors()->add('due_date', __('Choose a date for the due time.'));
                }

                $type = $this->input('related_type');

                if ($validator->errors()->has('related_type') || ! $type) {
                    return;
                }

                // Only the user's own records can be linked.
                if (TaskRelations::find($this->user(), $type, (int) $this->input('related_id')) === null) {
                    $validator->errors()->add('related_id', __('The selected item could not be found.'));
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function taskAttributes(): array
    {
        $data = $this->validated();
        $hasRelation = ! empty($data['related_type']);

        return [
            ...$data,
            'related_type' => $hasRelation ? $data['related_type'] : null,
            'related_id' => $hasRelation ? (int) $data['related_id'] : null,
        ];
    }
}
