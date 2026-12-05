<?php

namespace App\Http\Requests\Staff;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'institution_id' => ['required', 'integer', 'exists:institutions,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'employee_number' => ['nullable', 'string', 'max:80'],
            'department' => ['nullable', 'string', 'max:150'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'employment_type' => ['nullable', 'string', 'max:50'],
            'employment_status' => ['sometimes', Rule::in(['active', 'suspended', 'terminated', 'inactive'])],
            'date_of_employment' => ['nullable', 'date'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'additional_information' => ['nullable', 'array'],
        ];
    }
}
