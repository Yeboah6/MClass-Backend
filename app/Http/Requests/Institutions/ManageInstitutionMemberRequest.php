<?php

namespace App\Http\Requests\Institutions;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManageInstitutionMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $rules = [
            'employee_number' => ['nullable', 'string', 'max:80'],
            'membership_status' => ['sometimes', Rule::in(['active', 'suspended', 'inactive'])],
            'joined_at' => ['nullable', 'date'],
        ];

        if ($this->isMethod('POST')) {
            $rules['user_id'] = ['required', 'integer', 'exists:users,id'];
        }

        return $rules;
    }
}
