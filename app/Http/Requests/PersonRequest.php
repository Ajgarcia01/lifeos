<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesRouteModel;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PersonRequest extends FormRequest
{
    use AuthorizesRouteModel;

    /**
     * Ownership is checked before validation (404 for other users' records).
     */
    public function authorize(): Response
    {
        return $this->authorizeRouteModel('person');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'relationship' => ['nullable', 'string', 'max:50'],
            'birthday_month' => ['nullable', 'integer', 'between:1,12', 'required_with:birthday_day'],
            'birthday_day' => ['nullable', 'integer', 'between:1,31', 'required_with:birthday_month'],
            'birth_year' => ['nullable', 'integer', 'min:1900', 'max:'.now()->year],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'last_seen_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$this->user()->localToday()->toDateString()],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $month = $this->input('birthday_month');
                $day = $this->input('birthday_day');

                if ($this->filled('birth_year') && ! $month) {
                    $validator->errors()->add('birth_year', __('Add the birthday day and month first.'));
                }

                if ($validator->errors()->isNotEmpty() || ! $month || ! $day) {
                    return;
                }

                // Unknown year: validate against a leap year so 29 February is allowed.
                if (! checkdate((int) $month, (int) $day, (int) ($this->input('birth_year') ?: 2000))) {
                    $validator->errors()->add('birthday_day', __('That date does not exist.'));
                }
            },
        ];
    }
}
